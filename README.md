# A PHP/Laravel Port of Shopify/maintenance_tasks package

[![Latest Version on Packagist](https://img.shields.io/packagist/v/melassy/laravel-maintenance-tasks.svg?style=flat-square)](https://packagist.org/packages/melassy/laravel-maintenance-tasks)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/melassy/laravel-maintenance-tasks/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/melassy/laravel-maintenance-tasks/actions?query=workflow%3Arun-tests+branch%3Amain)
[![GitHub Code Style Action Status](https://img.shields.io/github/actions/workflow/status/melassy/laravel-maintenance-tasks/fix-php-code-style-issues.yml?branch=main&label=code%20style&style=flat-square)](https://github.com/melassy/laravel-maintenance-tasks/actions?query=workflow%3A"Fix+PHP+code+style+issues"+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/melassy/laravel-maintenance-tasks.svg?style=flat-square)](https://packagist.org/packages/melassy/laravel-maintenance-tasks)

This is where your description should go. Limit it to a paragraph or two. Consider adding a small example.

## Support us

[<img src="https://github-ads.s3.eu-central-1.amazonaws.com/laravel-maintenance-tasks.jpg?t=1" width="419px" />](https://spatie.be/github-ad-click/laravel-maintenance-tasks)

We invest a lot of resources into creating [best in class open source packages](https://spatie.be/open-source). You can support us by [buying one of our paid products](https://spatie.be/open-source/support-us).

We highly appreciate you sending us a postcard from your hometown, mentioning which of our package(s) you are using. You'll find our address on [our contact page](https://spatie.be/about-us). We publish all received postcards on [our virtual postcard wall](https://spatie.be/open-source/postcards).

## Installation

You can install the package via composer:

```bash
composer require melassy/laravel-maintenance-tasks
```

You can publish and run the migrations with:

```bash
php artisan vendor:publish --tag="laravel-maintenance-tasks-migrations"
php artisan migrate
```

You can publish the config file with:

```bash
php artisan vendor:publish --tag="laravel-maintenance-tasks-config"
```

This is the contents of the published config file:

```php
return [
];
```

Optionally, you can publish the views using

```bash
php artisan vendor:publish --tag="laravel-maintenance-tasks-views"
```

## Usage

```php
$laravelMaintenanceTasks = new Melassy\LaravelMaintenanceTasks();
echo $laravelMaintenanceTasks->echoPhrase('Hello, Melassy!');
```

## Testing

```bash
composer test
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) for details.

## Security Vulnerabilities

Please review [our security policy](../../security/policy) on how to report security vulnerabilities.

## Credits

- [mhassan](https://github.com/3assy2018)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
