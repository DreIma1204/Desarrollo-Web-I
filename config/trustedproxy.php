<?php

return [
    /*
    | Comma-separated IPs/CIDRs of trusted reverse proxies. For local
    | cloudflared, the loopback addresses are sufficient.
    */
    'proxies' => env('TRUSTED_PROXIES', '127.0.0.1,::1'),
];
