<?php
if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
    $_SERVER['HTTPS'] = 'on';
} elseif (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
    $_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
}

#Notificação MercadoPago
$protocol = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$url = $protocol . '://' . $_SERVER['HTTP_HOST'];

$json_event = file_get_contents('php://input', true);
$event = json_decode($json_event);

if($event){
file_get_contents(''.$url.'/checkout/mercadopago/complete?payment_id='.$event->data->id.'');

}
#End Notificação MercadoPago