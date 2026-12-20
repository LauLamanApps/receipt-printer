# Print from the browser

JavaScript can print straight to a Star printer in the network of the visitor, while your server is somewhere else. A
browser cannot open a socket to port 9100, but many Star printers also accept print data over http. Star calls this
[WebPRNT](https://star-m.jp/products/s_print/sdk/webprnt/manual/en/_sampleProgram.htm).

PHP turns the receipt into bytes, JavaScript sends them to the printer, and the printer answers whether it printed.

!!! note

    This is a recipe, not a part of the packages. Copy the two pieces below into your app. An mC-Print2 confirmed the
    prints made this way; other Star printers are not tested
    yet. It does not work with other brands.

## Printers that support it

According to [Star](https://star-m.jp/products/s_print/sdk/webprnt/manual/en/_interfaceTable.htm), over LAN:

- **mC-Print2:** MCP20, MCP20B and MCP21LB
- **mC-Print3:** MCP30, MCP31L, MCP31LB, MCP31C and MCP31CB, but not the MCP31CI and MCP31CBI
- **TSP650 II:** with an IFBD-HE07X, HE08X, HI01X or HI02X interface

## 1. Give the browser the bytes

Use a connection that keeps the bytes instead of sending them, such as `InMemoryTransport` from
[your own connection](extending.md#your-own-connection):

```php
$transport = new InMemoryTransport();
(new Printer($settings, $driver, $transport))->print($receipt);

header('Content-Type: application/json');
echo json_encode(['data' => base64_encode($transport->bytes)]);
```

## 2. Send them to the printer

```js title="webprnt.js"
/**
 * Prints from the browser to a Star printer on the local network, with the
 * WebPRNT interface of the printer. The bytes come from the PHP driver.
 *
 * @param {string} host IP address of the printer
 * @param {string} data base64 encoded StarPRNT commands
 * @returns {Promise<{printed: boolean, code: string, problems: string[]}>}
 */
export async function printRaw(host, data) {
    // A browser does not let a https page send a http request
    const scheme = location.protocol === 'https:' ? 'https' : 'http';
    const request = escapeXml(`<root><rawdata>${data}</rawdata></root>`);

    const response = await fetch(`${scheme}://${host}/StarWebPRNT/SendMessage`, {
        method: 'POST',
        headers: { 'Content-Type': 'text/xml; charset=UTF-8' },
        body: `<StarWebPrint xmlns="http://www.star-m.jp" xmlns:i="http://www.w3.org/2001/XMLSchema-instance"><Request>${request}</Request></StarWebPrint>`,
        signal: AbortSignal.timeout(30_000),
    });
    if (!response.ok) throw new Error(`The printer answered with http status ${response.status}.`);

    // The answer is XML in XML: <Response>&lt;root&gt;...&lt;/root&gt;</Response>
    const parse = (xml) => new DOMParser().parseFromString(xml, 'text/xml');
    const answer = parse(await response.text()).getElementsByTagName('Response')[0]?.textContent;
    if (!answer) throw new Error('The answer is not from a printer with WebPRNT.');
    const value = (name) => parse(answer).querySelector(name)?.textContent.trim() ?? '';

    return {
        printed: value('success') === 'true',
        code: value('code'),
        problems: problems(value('status')),
    };
}

/** Reads the automatic status of the printer: hexadecimal, two digits per byte. */
function problems(status) {
    const isSet = (byte, bit) => (parseInt(status.slice(byte * 2, byte * 2 + 2), 16) & bit) !== 0;

    return [
        [2, 0x20, 'cover open'],
        [5, 0x08, 'paper empty'],
        [5, 0x04, 'paper near end'],
        [3, 0x40, 'head too hot'],
        [3, 0x08, 'cutter error'],
        [3, 0x20, 'unrecoverable error'],
        [2, 0x08, 'offline'],
    ].filter(([byte, bit]) => isSet(byte, bit)).map(([, , name]) => name);
}

function escapeXml(text) {
    return text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}
```

```js
import { printRaw } from './webprnt.js';

const response = await fetch('/receipt');
const { data } = await response.json();

const result = await printRaw('192.168.0.12', data);
if (!result.printed) {
    alert(`Not printed: ${result.problems}`);
}
```

## When it does not work

**The request fails.** The browser does not tell why. Open the IP address of the printer in a new tab: you should see
its settings page.

**Your page uses https.** Then the printer needs https too, with a certificate that the browser trusts.
[Star explains how to set it up](https://star-m.jp/products/s_print/mcprint3/manual/en/settings/settingsWebPRNT.htm).

**The browser asks for permission.** Allow the page to reach devices in the local network.

**Code `2001`.** The printer is busy with another device and did not print. Send the receipt again.
