<?php

namespace PayPalCheckoutSdk\Core;


use PayPalHttp\Injector;

class GzipInjector implements Injector
{
    public function inject($httpRequest)
    {
        // a compressed answer could not be read without the decoder
        if (function_exists("gzdecode")) {
            $httpRequest->headers["Accept-Encoding"] = "gzip";
        }
    }
}
