<?php defined('BASEPATH') OR exit('No direct script access allowed');

require_once 'mercadopago/autoload.php';

use MercadoPago\Api\Amount;
use MercadoPago\Api\Details;
use MercadoPago\Api\Item;
use MercadoPago\Api\ItemList;
use MercadoPago\Api\Payer;
use MercadoPago\Api\Payment;
use MercadoPago\Api\RedirectUrls;
use MercadoPago\Api\Transaction;
use MercadoPago\Api\ExecutePayment;
use MercadoPago\Api\PaymentExecution;
/**
 * Paypal PHP SDK
 */
class mercadopagoapi {
	private $apiContext;
	
	public function __construct($mercadopago_access_token = null, $mode = "") {
		if ($mercadopago_access_token != "") {
			$this->apiContext =  MercadoPago\SDK::setAccessToken($mercadopago_access_token);
		}
	}
    
	/**
	 *
	 * Define Payment && Create payment.
	 *
	 */
	function  create_payment($data = "", $mode){
		/*----------  Set Sanbox mode or Live  ----------*/
	 /*	$this->apiContext->setConfig(
	        array(
	            'mode' => $mode,
	        )
	    ); */
		echo 'oi';
        //exit;
		// Create new payer and method
		$payer = new Payer();
		$payer->setPaymentMethod("mercadopago");

		// Set redirect URLs
		$redirectUrls = new RedirectUrls();
		$redirectUrls->setReturnUrl($data->redirectUrls)
		  ->setCancelUrl($data->cancelUrl);

		// Set payment amount
		$amount = new Amount();
		$amount->setCurrency($data->currency)
		  ->setTotal($data->amount);

		// Set transaction object
		$transaction = new Transaction();
		$transaction->setAmount($amount)
		  ->setDescription($data->description);

		// Create the full payment object
		$payment = new Payment();
		$payment->setIntent('sale')
		  ->setPayer($payer)
		  ->setRedirectUrls($redirectUrls)
		  ->setTransactions(array($transaction));
		// Create payment with valid API context
		try {
		  	$payment->create($this->apiContext);
		  	// Get PayPal redirect URL and redirect the customer
		  	$approvalUrl = $payment->getApprovalLink();
		  	set_session('mercadopago_payment_id', $payment->id);
		  	// Redirect the customer to $approvalUrl
		  	$result = array(
	        	'status'          => true,
	        	'message'         => 'success',
	        	'approvalUrl'     => $approvalUrl ,
	        );
		} catch (MercadoPago\Exception\MercadoPagoConnectionException $ex) {
		  	$result = array(
	        	'status'      => false,
	        	'message'     => $ex->getMessage(),
    		);
		} 
		return (object)$result;
	}

	/**
	 *
	 * Execute payment 
	 * If the customer accepts the payment, you can execute the payment.
	 * To execute the payment, set the payment ID and payer ID parameters in the request:
	 *
	 */
	public function execute_payment($paymentId, $payerId, $mode){

		$this->apiContext->setConfig(
	        array(
	            'mode' => $mode,
	        )
	    );
		// Get payment object by passing paymentId
		$payment = Payment::get($paymentId, $this->apiContext);
		// Execute payment with payer ID
		$execution = new PaymentExecution();
		$execution->setPayerId($payerId);

		try {
		  // Execute payment
		  $result = $payment->execute($execution, $this->apiContext);
		} catch (MercadoPago\Exception\MercadoPagoConnectionException $ex) {
		  pr($ex->getMessage(), 1);
		  die($ex);
		}

		return $result;
	}
}