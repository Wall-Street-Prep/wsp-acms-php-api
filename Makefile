
install:
	composer install --no-interaction

update:
	composer update

test:
	vendor/bin/phpunit
