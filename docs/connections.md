# Connections

A connection delivers the commands to the printer. The packages call it a transport. Choose one by what can reach the
printer.

Socket and USB send the commands straight from PHP, without a printer driver or print queue on the operating system.
They do not depend on the brand. CloudPRNT, printing from the browser and, for now, IPP only work with Star printers.

| Connection | What it needs | Tested on |
|---|---|---|
| [CloudPRNT](cloudprnt/index.md) | A printer that can reach your server over http(s), from any network | mC-Print2 |
| [Socket](#socket) | A server in the same network as the printer | mC-Print2 |
| [USB](#usb) | Linux, with the printer plugged into the server | mC-Print2, TSP650 II |
| [CUPS](#cups) | macOS or Linux, with a print queue and the `lpr` command | Not yet |
| [Bluetooth](#bluetooth) | A PHP stream transport for `bt://` addresses | Not yet |
| [IPP](#ipp) | The `lpr` command and an mC-Print2 on USB | Not yet |

JavaScript can also [print from the browser](browser.md) to a printer in the network of the visitor.

The examples below use `$factory` and `$settings` from [getting started](getting-started.md#2-name-your-printer). The
options are the same in the Symfony and Laravel configuration.

If printing fails, the connections throw a `RuntimeException`. No error means the data was delivered, not that it came
out on paper: only CloudPRNT reports that back.

## Socket

```php
$printer = $factory->socket($settings, '192.168.0.12', 9100);
```

| Option | Default | |
|---|---|---|
| `host` | required | IP address or host name |
| `port` | `9100` | |

Give the printer a fixed IP address, in its own settings or in your router. Connecting takes up to 30 seconds before it
fails.

## USB

```php
$printer = $factory->usb($settings, '/dev/usb/lp0');
```

| Option | Default | |
|---|---|---|
| `device` | `/dev/usb/lp0` | Path of the device |

PHP must be allowed to write to the device. On most Linux systems that means adding its user to the `lp` group.

## CUPS

```php
$printer = $factory->cups($settings, 'receipts');
```

| Option | Default | |
|---|---|---|
| `printer_name` | required | Name of the print queue |

The job is sent with `lpr -o raw`, so CUPS does not change it.

!!! warning

    The name becomes part of a shell command. Never use a name that a visitor entered. A failed `lpr` command does not
    give an exception.

## Bluetooth

```php
$printer = $factory->bluetooth($settings, '00:11:62:aa:bb:cc', channel: 1);
```

| Option | Default | |
|---|---|---|
| `address` | required | Bluetooth address |
| `channel` | `1` | |

PHP does not come with a `bt://` stream transport, so this only works with an extension that adds one.

## IPP

```php
$printer = $factory->Ipp($settings, '2551234567890');
```

| Option | Default | |
|---|---|---|
| `serial` | required | Serial number of the printer |

The job is sent with `lpr` to `usb://Star/mC-Print2?serial=…`, so for now it can only work for an mC-Print2 on USB. The
serial number becomes part of a shell command, so never use one that a visitor entered.

## CloudPRNT

The printer collects its jobs from your app. See [how it works](cloudprnt/index.md).

| Option | Default | |
|---|---|---|
| `mac` | required | MAC address of the printer |

Did you try a connection that is not tested yet? Please
[tell how it went](https://github.com/LauLamanApps/receipt-printer/issues).
