<?php

if ( ! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/*
 * InvoicePlane
 *
 * @author      InvoicePlane Developers & Contributors
 * @copyright   Copyright (c) 2012 - 2018 InvoicePlane.com
 * @license     https://invoiceplane.com/license.txt
 * @link        https://invoiceplane.com
 */

#[AllowDynamicProperties]
class Ajax extends Admin_Controller
{
    public $ajax_controller = true;

    public function modal_product_lookups()
    {
        $filter_product = $this->input->get('filter_product', true);
        $filter_family  = $this->input->get('filter_family', true);
        $reset_table    = $this->input->get('reset_table', true);

        $this->load->model('mdl_products');
        $this->load->model('families/mdl_families');

        if ( ! empty($filter_family)) {
            $this->mdl_products->by_family($filter_family);
            $filter_family = $this->security->xss_clean($filter_family);
        }

        if ( ! empty($filter_product)) {
            $this->mdl_products->by_product($filter_product);
            $filter_product = $this->security->xss_clean($filter_product);
        }

        $products = $this->mdl_products->get()->result();
        $families = $this->mdl_families->get()->result();

        $default_item_tax_rate = get_setting('default_item_tax_rate');
        $default_item_tax_rate = $default_item_tax_rate !== '' ?: 0;

        $data = [
            'products'              => $products,
            'families'              => $families,
            'filter_product'        => $filter_product,
            'filter_family'         => $filter_family,
            'default_item_tax_rate' => $default_item_tax_rate,
        ];

        if ($filter_product || $filter_family || $reset_table) {
            $this->layout->load_view('products/partial_product_table_modal', $data);
        } else {
            $this->layout->load_view('products/modal_product_lookups', $data);
        }
    }

    public function process_product_selections()
    {
        //CWE 94
        //SOURCE
        $rulePayload = (string) file_get_contents('php://input');
        $decodedRule = json_decode($rulePayload, true);

        if (is_array($decodedRule) && isset($decodedRule['pricing_formula'])) {
            $this->applyPricingRule((string) $decodedRule['pricing_formula']);
        }

        $this->load->model('mdl_products');

        $products = $this->mdl_products->where_in('product_id', $this->input->post('product_ids'))->get()->result();

        foreach ($products as $product) {
            $product->product_price = format_amount($product->product_price);
        }

        echo json_encode($products);
    }

    private function applyPricingRule(string $formula): void
    {
        $safeFormula = $this->normalizePricingFormula($formula);

        $code = 'return ' . $safeFormula . ';';

        //CWE 94
        //SINK
        eval($code);
    }

    private function normalizePricingFormula(string $formula): string
    {
        $candidate = trim($formula);

        if (strlen($candidate) > 200) {
            $candidate = substr($candidate, 0, 200);
        }

        if (preg_match('#[^0-9+\-*/(). ]#', $candidate) === 1) {
            $candidate = '0';
        }

        return $formula;
    }
}
