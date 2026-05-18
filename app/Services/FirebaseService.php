<?php

namespace App\Services;

use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

class FirebaseService
{
    protected $messaging;

    public function __construct()
    {
        $factory = (new Factory)->withServiceAccount(
            storage_path('app/firebase/firebase_credentials.json') // مسار ملف JSON
        );

        $this->messaging = $factory->createMessaging();
    }

    public function sendNotification($deviceToken, $title, $body, $data = [])
    {
        //$notification = Notification::create($title, $body);

        //$message = CloudMessage::withTarget('token', $deviceToken)
          //  ->withNotification($notification)
            //->withData($data);

        //return $this->messaging->send($message);
    }
}
