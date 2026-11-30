<?php

namespace FormulaBuketa;

final class CheckoutPickup
{
    // Public shops listed on /contacts/. The warehouse is not a customer pickup point.
    public const STORES = [
        'liteyny' => 'Литейный проспект, д. 26',
        'nakhimova' => 'ул. Нахимова, д. 5',
    ];

    public static function applyToOrder($order, $userResult, $request, $params): void
    {
        if (($params['ACTION_VARIABLE'] ?? '') !== 'soa-action'
            || ($params['PATH_TO_BASKET'] ?? '') !== SITE_DIR . 'basket/'
            || !$request->isPost() || $request->get('soa-action') !== 'saveOrderAjax'
            || !check_bitrix_sessid()) {
            return;
        }

        foreach ($order->getShipmentCollection() as $shipment) {
            if ($shipment->isSystem() || (int)$shipment->getDeliveryId() !== 2) {
                continue;
            }

            $store = $request->getPost('formula_pickup_store');
            $address = $order->getPropertyCollection()->getAddress();
            if ($address) {
                $address->setValue(is_string($store) && isset(self::STORES[$store])
                    ? self::STORES[$store]
                    : self::STORES['liteyny']);
            }
            return;
        }
    }
}

\AddEventHandler('sale', 'OnSaleComponentOrderCreated', [CheckoutPickup::class, 'applyToOrder'], 20);
