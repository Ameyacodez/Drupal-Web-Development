<?php

namespace Drupal\event_registration\Service;

use Drupal\Core\Mail\MailManagerInterface;
use Drupal\Core\Config\ConfigFactoryInterface;

class MailService {

  protected $mailManager;
  protected $configFactory;

  public function __construct(MailManagerInterface $mailManager, ConfigFactoryInterface $configFactory) {
    $this->mailManager = $mailManager;
    $this->configFactory = $configFactory;
  }

  public function sendMail($to, $params) {
    $this->mailManager->mail('event_registration', 'notify', $to, 'en', $params);
  }

}
