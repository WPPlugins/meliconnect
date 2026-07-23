<?php

namespace Meliconnect\Meliconnect\Core;

use Meliconnect\Meliconnect\Core\UI\Components\Adjustment;
use Meliconnect\Meliconnect\Core\UI\Components\Button;
use Meliconnect\Meliconnect\Core\UI\Components\Card;
use Meliconnect\Meliconnect\Core\UI\Components\CardHeader;
use Meliconnect\Meliconnect\Core\UI\Components\Checkbox;
use Meliconnect\Meliconnect\Core\UI\Components\Field;
use Meliconnect\Meliconnect\Core\UI\Components\Input;
use Meliconnect\Meliconnect\Core\UI\Components\Notice;
use Meliconnect\Meliconnect\Core\UI\Components\PageHeader;
use Meliconnect\Meliconnect\Core\UI\Components\Select;
use Meliconnect\Meliconnect\Core\UI\Components\Textarea;

if (!defined('ABSPATH')) {
    exit;
}

class UI
{
    public const COLLAPSE_NEVER = 'never';
    public const COLLAPSE_EXPANDED = 'expanded';
    public const COLLAPSE_COLLAPSED = 'collapsed';

    public static function pageHeader(array $args = []): void
    {
        PageHeader::render($args);
    }

    public static function card(array $args = []): void
    {
        Card::render($args);
    }

    public static function cardHeader(array $args = []): void
    {
        CardHeader::render($args);
    }

    public static function field(array $args = []): void
    {
        Field::render($args);
    }

    public static function select(array $args = []): void
    {
        Select::render($args);
    }

    public static function input(array $args = []): void
    {
        Input::render($args);
    }

    public static function textarea(array $args = []): void
    {
        Textarea::render($args);
    }

    public static function checkbox(array $args = []): void
    {
        Checkbox::render($args);
    }

    public static function notice(array $args = []): void
    {
        Notice::render($args);
    }

    public static function button(array $args = []): void
    {
        Button::render($args);
    }

    public static function adjustment(array $args = []): void
    {
        Adjustment::render($args);
    }
}