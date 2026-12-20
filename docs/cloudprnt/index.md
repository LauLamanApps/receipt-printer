# CloudPRNT

With [Star CloudPRNT](https://star-m.jp/products/s_print/sdk/StarCloudPRNT/manual/en/index.html) the printer asks your
server for jobs. Your server never connects to the printer, so the printer can be in any network, behind any router.

```mermaid
sequenceDiagram
    participant App as Your app
    participant Server as /cloudprnt
    participant Printer
    App->>Server: $printer->print($receipt)
    Note over Server: The job waits in the queue
    loop Every few seconds
        Printer->>Server: POST: any jobs for me?
        Server-->>Printer: Yes, with a token
        Printer->>Server: GET: download the job
        Server-->>Printer: The receipt as StarPRNT
        Printer->>Server: DELETE: printed, or what went wrong
    end
```

This has three advantages over the other connections:

- Printing works while the printer is off. It prints once it is back.
- The printer reports whether a job was printed.
- Every poll tells the state of the printer, such as an open cover or an empty roll.

The price is a short delay: a job waits for the next poll.

!!! note "Only for Star printers"

    CloudPRNT is a protocol of Star Micronics, built into the printer. We found no other brand that supports it. Epson,
    for example, has its own protocol,
    [Server Direct Print](https://download4.epson.biz/sec_pubs/pos/reference_en/technology/server_direct_print.html),
    which these packages do not support. Use a [direct connection](../connections.md) for other brands.

## Set up the server

- [Symfony](symfony.md): routes, Doctrine storage, events and certificates.
- [Laravel](laravel.md): routes, database storage, events and certificates.
- [Plain PHP](php.md): the protocol, for any framework.

## Set up the printer

1. Open the web configuration of the printer, by its IP address in a browser, or use the Star Quick Setup Utility.
2. Turn on CloudPRNT.
3. Set the server URL, for example `https://your-app.example/cloudprnt`.
4. Enter the [user name and password](security.md), if your server has them.
5. Save, and let the printer restart.

The printer must be able to reach the URL, so `localhost` does not work. While you develop, use the network address of
your computer.

!!! tip "Does nothing happen?"

    Look in the log of your web server for `POST /cloudprnt`. No requests means that the printer cannot reach the
    server. With a `401`, the user name or password is wrong. With https, the printer must
    [trust the certificate](security.md#https).
