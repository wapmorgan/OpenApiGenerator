<?php

// The standalone test suite has no Yii dependency. The scraper uses only these
// framework types and the application alias to discover the fixture actions.
namespace {
    class Yii
    {
        public static function getAlias($alias)
        {
            return $alias === '@app' ? __DIR__ : false;
        }
    }
}

namespace yii\web {
    class Controller {}
}

namespace yii\base {
    class Action {}
}
