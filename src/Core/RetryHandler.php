<?php
namespace Socketlabs\Core;

class RetryHandler{

    private $httpClient;
    private $endpointUrl;
    private $retrySettings;

    const ERROR_CODES = array(500, 502, 503, 504);

    public function __construct($client, $endpointurl, $settings){

        $this->httpClient = $client;
        $this->endpointUrl = $endpointurl;
        $this->retrySettings = $settings;

    }

    public function send(){

        if ($this->retrySettings->getMaximumNumberOfRetries() == 0){

            $context = stream_context_create($this->httpClient);
            $response = @file_get_contents($this->endpointUrl, FALSE, $context);
            $responseHeaders = http_get_last_response_headers();

            if ($responseHeaders !== false && $responseHeaders !== null && !empty($responseHeaders)) {
                return array($response, $responseHeaders);
            }
            else {
                return array($response);
            }

        }

        $attempts = 0;

        do {

            $waitInterval = (int)$this->retrySettings->getNextWaitInterval($attempts)/1000;

            $context = stream_context_create($this->httpClient);
            $response = @file_get_contents($this->endpointUrl, FALSE, $context);
            $responseHeaders = http_get_last_response_headers();

            $hasHeaders = $responseHeaders !== false && $responseHeaders !== null && !empty($responseHeaders);
            $statusCode = $hasHeaders ? intval(explode(" ", $responseHeaders[0])[1]) : 0;

            if (($attempts < $this->retrySettings->getMaximumNumberOfRetries()) && (($response === FALSE && !$hasHeaders) || (in_array($statusCode, self::ERROR_CODES)))){

                $attempts++;
                sleep($waitInterval);

            }
            else{
                return $hasHeaders ? array($response, $responseHeaders) : array($response);
            }

        } while(TRUE);
    }

}
