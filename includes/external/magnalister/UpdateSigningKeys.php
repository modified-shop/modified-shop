<?php
/**
 * 888888ba                 dP  .88888.                    dP                
 * 88    `8b                88 d8'   `88                   88                
 * 88aaaa8P' .d8888b. .d888b88 88        .d8888b. .d8888b. 88  .dP  .d8888b. 
 * 88   `8b. 88ooood8 88'  `88 88   YP88 88ooood8 88'  `"" 88888"   88'  `88 
 * 88     88 88.  ... 88.  .88 Y8.   .88 88.  ... 88.  ... 88  `8b. 88.  .88 
 * dP     dP `88888P' `88888P8  `88888'  `88888P' `88888P' dP   `YP `88888P' 
 *
 *                          m a g n a l i s t e r
 *                                      boost your Online-Shop
 *
 * -----------------------------------------------------------------------------
 * $Id$
 *
 * (c) 2010 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

defined('_VALID_XTC') or die('Direct Access to this location is not allowed.');

/*
 * Public keys of the update servers. An update is only installed if its manifest (magnalister/manifest.list) is
 * signed by one of these keys (RSA, SHA-256). Each server signs with its own key; the "key" field of the manifest
 * answer names the fingerprint, which is the array key here.
 *
 * The private keys stay on the servers, in /var/www/vhosts/magnalister.com/conf/update-signing/.
 *
 * This file is updated like any other plugin file, but the order matters: a manifest is always checked with the keys
 * already installed in the shop, and only after that check the new version of this file is written (its hash is in
 * the manifest). Never check a manifest with keys that came in the same download. This is also how keys are changed:
 * an update signed with a current key ships the new list.
 *
 * Fingerprint: openssl pkey -pubin -in <key> -outform DER | openssl dgst -sha256 -binary | base64
 */
return array (
	// Zeus (api-zeus.magnalister.com)
	'SHA256:33Fx225GxcKzSLI+WpXF8566bRZNJNwbLsNd42Re3PI' =>
		"-----BEGIN PUBLIC KEY-----\n"
		."MIIBojANBgkqhkiG9w0BAQEFAAOCAY8AMIIBigKCAYEAup9raRRDUJvLKTG9P1r2\n"
		."X6Ben7RpOGvknyllfI4yqRyw7CcDvXMKphNkjOLvqh2d6O/ddER1TCOaH806GFeN\n"
		."oTEgGbi7At9FD3lqhsMK6M4mpu15WQ7RbbJLT27Ec1W5I3Z/HelpAmNJJ7oeBgm2\n"
		."Rz4wlpeXL55UqPUwMdnkORW8nfnpgqyp+Fqcjk/1wFdbvv9nm8EAnn+xiHnHaAFN\n"
		."VoS8cJwRqQkO86yXRMcVjDSpsKJjdipmnAd4OmkAH7xA7+uptbX3hdg2I3f2Bi6d\n"
		."Xlpxq1kT8xpw+tZWiY/gYnBS/oSPXr+arC6eBLQ40jB149fGVWQrdtxcNsozqyo4\n"
		."D6QbJ0LKk5rXTCX0Gi1oQF9nufEnx/t/9DXY0rgMjAUPwFfgUSyfrcixo15MtLMK\n"
		."doymeDciLbjWRQfn1CBnO6alNA9O0bonqovfitn1XMB47NAFOOIUJWWjwo+HrK0Q\n"
		."76LqXRosPHQ5gwcQSQZVTZKjWeTT01bF3Y0EfMASb6HnAgMBAAE=\n"
		."-----END PUBLIC KEY-----\n",
	// Hades (api-hades.magnalister.com)
	'SHA256:yUPU4lrxm8Dw+NYcb2Lj6a+nusIz8WVBG1f5exOFS5c' =>
		"-----BEGIN PUBLIC KEY-----\n"
		."MIIBojANBgkqhkiG9w0BAQEFAAOCAY8AMIIBigKCAYEA42cyYRPClEOb4hRXQT2k\n"
		."2v2DpoK1hENKqYqW030XIvaZ0CxzxHatbPa/cO4ndUbpeEIiLGNRddv5v3322f7y\n"
		."CSZyQaR4RicG4OfuHTaKppUtLtZ7rzIsyKhgX93ceI+M4cAZKG0gdReMarWpgQ3B\n"
		."qWOpaaHp4gm2/v1YiNRCIM9g3XcaKIIFZmrWVlmdkySM1W+wmzW+pkkW1BvcIEQA\n"
		."c6s3H+BnsjkbEVi9Zy7IlKOMKeBDYorvesAJGRAlLg27Y/Zi8c56hpEfyz71Fq3s\n"
		."ulrR2WmgpOo7BLNwnlwQaqj9GiCNwZ5aYsRYthk0PrI85h23Kpq0Rtj5kjhlefQ4\n"
		."Hp0eEXuHLGiPxIoh4sYpi0KwPC6BOiSXj6+7OO48pfXgJK6Va7rDhZ3PGB8MH4xH\n"
		."SM6cFfPV8ODEJLgWJWMH41BWTTpteCWzG2nrqJuB4BZVmJ7uLwiiwKwzCogn7l76\n"
		."ufELKWeuI87p041jhhhpx3qrH6cQIuIMtCMlLOgoPoQvAgMBAAE=\n"
		."-----END PUBLIC KEY-----\n",
	// Demeter (api-demeter.magnalister.com)
	'SHA256:rJDOHztDKzkli+iyO7hrwtHCDrt504kx1HAa7JtbzCw' =>
		"-----BEGIN PUBLIC KEY-----\n"
		."MIIBojANBgkqhkiG9w0BAQEFAAOCAY8AMIIBigKCAYEApPMY+27R5vLde4jhil8h\n"
		."IN9w01VN1WTqbTZlG4SH+t/1IMAi0gMbnW/9geoJDsWim1I5YCXuiTxGRe2hXhnA\n"
		."pnp5gdN6nxlfZJtLz0mJ9lMMKFK4ouncRX+QkrnqlwSKqNqHM6X8U9Ldv3mIBLH4\n"
		."af5AU5jBVckIZFlvZfkp+55SioN2J60APUpUlIPOK6XpVPLSjAxV864wW6vHbW3S\n"
		."HTQze0uhoHFJxx0D19Lj/dEsRDyhkNsc1TRnLvziC8Tso+KzuVh6NTFZfnwEky67\n"
		."LBtHGBD0DpAa1BCx+ypIrAiiKybHfXrktz7WUGyx53/dAABPyT6GLji4fEQZnISH\n"
		."2ntfSe40nudOk7hPDFo01iVpiJQkK5k4YGN9uoYrUwGu5zcYUU2siSqqu3BF24fb\n"
		."mDri1XMwb+SITKL0qRgVeM3O/J96/HLRIeL7+j4eKnGndEuk96BMIfnUe3KJQ6L2\n"
		."gMke6Wf29RZ21UNhk9GQWQyb154Veteb4nCPDKPV5EfPAgMBAAE=\n"
		."-----END PUBLIC KEY-----\n",
);
