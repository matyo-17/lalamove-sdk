<?php

declare(strict_types=1);

use Carbon\Carbon;
use Matyo17\Lalamove\Lalamove;
use Matyo17\Lalamove\Coordinates;
use Matyo17\Lalamove\DeliveryDetails;
use Matyo17\Lalamove\DeliveryStops;
use Matyo17\Lalamove\Stops;
use Matyo17\Lalamove\Enums\ChangeDriverReason;
use Matyo17\Lalamove\Enums\Services;

require_once __DIR__.'/../vendor/autoload.php';

$env = parse_ini_file(__DIR__.'/../.env');

$lalamove = new Lalamove(
    api_key: $env['API_KEY'],
    api_secret: $env['API_SECRET'],
    sandbox: true,
);

/**
 * quotations
 */
$from = new DeliveryStops(
    coordinates: Coordinates::fromString("3.1427780826742193, 101.70046857079332"),
    address: "Warisan Merdeka Tower, Precinct, Kuala Lumpur City Centre, 50118 Kuala Lumpur, Federal Territory of Kuala Lumpur"
);
$to = new DeliveryStops(
    coordinates: Coordinates::fromString("3.1578402961856846, 101.71218381851456"),
    address: "Petronas Twin Tower, Kuala Lumpur City Centre, 50088 Kuala Lumpur, Federal Territory of Kuala Lumpur"
);

$quotation = $lalamove->makeQuotation(Services::CAR, [$from, $to], Carbon::now()->addHours());
$quotation_details = $lalamove->getQuotation($quotation['quotationId']);
var_dump($quotation_details);


/**
 * orders
 */
$stops = $quotation_details['stops'];

$sender = new DeliveryDetails(
    stop_id: $stops[0]['stopId'],
    name: "Sender",
    phone: "+60123456789"
);

$receiver = new DeliveryDetails(
    stop_id: $stops[1]['stopId'],
    name: "Receiver",
    phone: "+60123456789",
);

$order = $lalamove->placeOrder($quotation['quotationId'], $sender, [$receiver], true);
$order_details = $lalamove->getOrder($order['orderId']);
var_dump($order_details);


/**
 * priority fee
 */
$priority_fee = $lalamove->addPriorityFee($order['orderId'], "10.00");
var_dump($priority_fee);


/**
 * edit order
 */
$pickup = Stops::fromArray($order_details['stops'][0]);
$pickup->phone = "+60123456789";

$dropoff = new Stops(
    coordinates: new Coordinates("3.158042971670829", "101.71226216692325"),
    address: "201A-C, Jln Ampang, Kuala Lumpur City Centre, 50088 Kuala Lumpur, Wilayah Persekutuan Kuala Lumpur",
    name: "Matyo",
    phone: "+60123456789",
);

$edit_order = $lalamove->editOrder($order_details['orderId'], [$pickup, $dropoff]);
var_dump($edit_order);


/**
 * cancel order
 */
$cancel_order = $lalamove->cancelOrder($order_details['orderId']);
var_dump($cancel_order);


/**
 * get driver details
 */
$driver_details = $lalamove->getDriverDetails($order_details['orderId'], $order_details['drivers'][0]['driverId']);
var_dump($driver_details);


/**
 * change driver
 */
$change_driver = $lalamove->changeDriver($order_details['orderId'], $order_details['drivers'][0]['driverId'], ChangeDriverReason::DRIVER_ASKED_CHANGE);
var_dump($change_driver);


/**
 * get city info
 */
$cities = $lalamove->getCityInfo();
var_dump($cities);


/**
 * set webhook
 */
$webhook = $lalamove->setWebhook("https://webhook.site/32e3c3d7-2175-4c4a-87d3-cd0c84a2bb5d");
var_dump($webhook);
