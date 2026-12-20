# Security

A CloudPRNT URL without a login lets anyone who can reach it download print jobs. Set a user name and password, and use
https so that nobody can read them on the way.

## User name and password

Enter them in the CloudPRNT settings of the printer first, and then on the server. The other way around the printer
gets a `401` and stops printing. Both can be at most 63 characters long, and the user name cannot contain a colon.

=== "Symfony"

    ```yaml title="config/packages/receipt_printer_cloudprnt.yaml"
    receipt_printer_cloudprnt:
        username: '%env(CLOUDPRNT_USERNAME)%'
        password: '%env(CLOUDPRNT_PASSWORD)%'
    ```

    Does a firewall of your app already ask for a login on this path with `http_basic`? Then leave these out.

=== "Laravel"

    ```ini title=".env"
    CLOUDPRNT_USERNAME=printer
    CLOUDPRNT_PASSWORD=
    ```

    Requests fail until there is a login. Does your web server already ask for one on this path? Then set
    `allow_without_login` to `true` in `config/receipt-printer-cloudprnt.php`.

=== "Plain PHP"

    ```php
    use LauLamanApps\ReceiptPrinter\CloudPrnt\Security\BasicAuthenticator;

    $authenticator = new BasicAuthenticator($username, $password);

    if (!$authenticator->acceptsHeader($_SERVER['HTTP_AUTHORIZATION'] ?? null)) {
        http_response_code(401);
        header('WWW-Authenticate: '.BasicAuthenticator::CHALLENGE);
        exit;
    }
    ```

All printers share this login. A MAC address proves nothing: it is whatever the request says.

## A login per printer

Every customer, location or printer can have its own login. Return the account that logged in, or `null` to
refuse the printer:

=== "Symfony"

    ```php
    use LauLamanApps\ReceiptPrinter\CloudPrnt\Symfony\Security\PrinterAuthenticatorInterface;

    final readonly class PrinterAuthenticator implements PrinterAuthenticatorInterface
    {
        public function __construct(private CustomerRepository $customers) // your own storage
        {
        }

        public function authenticate(
            string $printerMac,
            ?string $username,
            #[\SensitiveParameter] ?string $password,
        ): ?string {
            $customer = $this->customers->findByPrinterLogin($username ?? '');
            if ($customer === null || !hash_equals($customer->printerPassword, $password ?? '')) {
                return null;
            }

            return $customer->ownsPrinter($printerMac) ? $customer->id : null;
        }
    }
    ```

    ```yaml title="config/packages/receipt_printer_cloudprnt.yaml"
    receipt_printer_cloudprnt:
        authenticator: App\CloudPrnt\PrinterAuthenticator
    ```

=== "Laravel"

    ```php
    namespace App\CloudPrnt;

    use App\Models\Customer;
    use Illuminate\Support\Facades\Hash;
    use LauLamanApps\ReceiptPrinter\CloudPrnt\Laravel\Security\PrinterAuthenticatorInterface;

    final class PrinterAuthenticator implements PrinterAuthenticatorInterface
    {
        public function authenticate(string $printerMac, ?string $username, #[\SensitiveParameter] ?string $password): ?string
        {
            $customer = Customer::firstWhere('printer_username', $username ?? '');
            if ($customer === null || !Hash::check($password ?? '', $customer->printer_password)) {
                return null;
            }

            // The MAC address is only what the request claims.
            return $customer->printers()->where('mac', $printerMac)->exists() ? (string) $customer->id : null;
        }
    }
    ```

    ```php title="config/receipt-printer-cloudprnt.php"
    'authenticator' => App\CloudPrnt\PrinterAuthenticator::class, // instead of the user name and password
    ```

It runs on every poll, so keep it fast. The built-in queues find jobs by MAC address alone, so always check that the
printer belongs to the account. If printers move between accounts, keep the
jobs per account in your own queue, in [Symfony](symfony.md#jobs-per-account) or
[Laravel](laravel.md#your-own-job-queue).

## https

Printers trust the usual certificate authorities, so a normal certificate on your domain just works.

For a server without one, for example in a local network, make your own for the host names and IP addresses in the
server URL:

=== "Symfony"

    ```bash
    bin/console receipt-printer:cloudprnt:certificate printers.example.com 10.0.0.5
    ```

    This writes to `config/cloudprnt-tls`; choose another folder with `--dir`.

=== "Laravel"

    ```bash
    php artisan receipt-printer:cloudprnt:certificate printers.example.com 10.0.0.5
    ```

    This writes to `storage/app/cloudprnt-tls`; choose another folder with `--dir`.

=== "Plain PHP"

    ```php
    use LauLamanApps\ReceiptPrinter\CloudPrnt\Security\CertificateGenerator;

    $generator = new CertificateGenerator(); // needs the openssl PHP extension
    $authority = $generator->createAuthority();
    $server = $generator->createServerCertificate($authority, ['printers.example.com', '10.0.0.5']);

    file_put_contents('ca.pem', $authority->certificate);
    file_put_contents('ca.key', $authority->privateKey);
    file_put_contents('server.pem', $server->certificate);
    file_put_contents('server.key', $server->privateKey);
    ```

1. Install `server.pem` and `server.key` in your web server.
2. Open *CloudPRNT* in the web configuration of the printer. Choose *Use custom CA-Certificate set* as HTTPS trust level
   and upload `ca.pem`.
3. Keep both `.key` files secret, and never commit them.

Make a new server certificate before the old one expires, with the same authority. Then the printers do not need a new
upload. The Symfony and Laravel commands do this when you run them again.
