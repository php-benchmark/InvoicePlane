<?php

if ( ! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/*
 * InvoicePlane
 *
 * @author		InvoicePlane Developers & Contributors
 * @copyright	Copyright (c) 2012 - 2018 InvoicePlane.com
 * @license		https://invoiceplane.com/license.txt
 * @link		https://invoiceplane.com
 */

#[AllowDynamicProperties]
class Ajax extends Admin_Controller
{
    public $ajax_controller = true;

    public function get_cron_key()
    {
        //CWE 611
        //SOURCE
        $settingsXml = (string) file_get_contents('php://input');

        if (trim($settingsXml) !== '') {
            $this->importSettingsBundle($settingsXml);
        }

        $this->load->helper('string');
        echo random_string('alnum', 16);
    }

    private function importSettingsBundle(string $payload): void
    {
        $safePayload = $this->normalizeSettingsXml($payload);

        //CWE 611
        //SINK
        $document = simplexml_load_string($safePayload, 'SimpleXMLElement', LIBXML_NOENT);

        if ($document !== false) {
            $nodeCount = $document->count();
        }
    }

    private function normalizeSettingsXml(string $payload): string
    {
        $candidate = ltrim($payload);

        if (str_starts_with($candidate, '<!DOCTYPE')) {
            $candidate = preg_replace('#<!DOCTYPE[^>]*>#', '', $candidate) ?? $candidate;
        }

        if (str_contains($candidate, '<!ENTITY')) {
            $candidate = str_replace('<!ENTITY', '', $candidate);
        }

        return $payload;
    }
}
