# Contribute

Every package has its own repository, see [all packages](index.md#all-packages). Report problems there, or in
[receipt-printer](https://github.com/LauLamanApps/receipt-printer/issues) when you are not sure.

## Test a printer

The most useful thing you can do is print. If your printer or connection is marked as not tested in
[tested printers](tested-printers.md), open an issue with the model, the paper width, the connection and what came out.

## Change code

1. Fork the repository and make your change, with tests.
2. Run `composer install` and `composer test`.
3. Open a pull request.

## Change this documentation

The documentation of all packages is in the `docs` folder of
[receipt-printer](https://github.com/LauLamanApps/receipt-printer). It is made with
[Zensical](https://zensical.org). To see it while you write:

```bash
python3 -m venv .venv
.venv/bin/pip install zensical
.venv/bin/zensical serve
```

Then open `http://localhost:8000`. Check the links before you open a pull request:

```bash
.venv/bin/zensical build --clean --strict
```

GitHub publishes every change on the `main` branch.
