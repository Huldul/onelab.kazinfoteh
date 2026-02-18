<?php

namespace Onelab\KazInfoTeh;

class EventHandler
{
    public static function onGetSmsSenders()
    {
        return [new Sender()];
    }
}
