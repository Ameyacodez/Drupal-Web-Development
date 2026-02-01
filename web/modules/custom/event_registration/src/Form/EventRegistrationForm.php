<?php

namespace Drupal\event_registration\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Database\Connection;
use Drupal\event_registration\Service\EventHelper;

class EventRegistrationForm extends FormBase {

  protected $database;
  protected $helper;

  public function __construct(Connection $database, EventHelper $helper) {
    $this->database = $database;
    $this->helper = $helper;
  }

  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database'),
      $container->get('event_registration.helper')
    );
  }

  public function getFormId() {
    return 'event_registration_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state) {

    // Category dropdown
    $form['category'] = [
      '#type' => 'select',
      '#title' => $this->t('Category'),
      '#options' => $this->helper->getCategories(),
      '#ajax' => [
        'callback' => '::updateEventDates',
        'wrapper' => 'event-date-wrapper',
      ],
      '#required' => TRUE,
    ];

    // Event Date dropdown
    $form['event_date'] = [
      '#type' => 'select',
      '#title' => $this->t('Event Date'),
      '#prefix' => '<div id="event-date-wrapper">',
      '#suffix' => '</div>',
      '#options' => [],
      '#ajax' => [
        'callback' => '::updateEventNames',
        'wrapper' => 'event-name-wrapper',
      ],
      '#required' => TRUE,
    ];

    // Event Name dropdown (value = event_id)
    $form['event_name'] = [
      '#type' => 'select',
      '#title' => $this->t('Event Name'),
      '#prefix' => '<div id="event-name-wrapper">',
      '#suffix' => '</div>',
      '#options' => [],
      '#required' => TRUE,
    ];

    // Other form fields
    $form['full_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Full Name'),
      '#required' => TRUE,
    ];

    $form['email'] = [
      '#type' => 'email',
      '#title' => $this->t('Email Address'),
      '#required' => TRUE,
    ];

    $form['college'] = [
      '#type' => 'textfield',
      '#title' => $this->t('College Name'),
      '#required' => TRUE,
    ];

    $form['department'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Department'),
      '#required' => TRUE,
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Register'),
    ];

    // Prepopulate AJAX dropdowns
    $category = $form_state->getValue('category') ?? '';
    $date = $form_state->getValue('event_date') ?? '';
    if ($category) {
      $form['event_date']['#options'] = $this->helper->getDatesByCategory($category);
    }
    if ($category && $date) {
      $form['event_name']['#options'] = $this->helper->getEvents($category, $date);
    }

    return $form;
  }

  public function updateEventDates(array &$form, FormStateInterface $form_state) {
    return $form['event_date'];
  }

  public function updateEventNames(array &$form, FormStateInterface $form_state) {
    return $form['event_name'];
  }

  public function validateForm(array &$form, FormStateInterface $form_state) {
    if (!filter_var($form_state->getValue('email'), FILTER_VALIDATE_EMAIL)) {
      $form_state->setErrorByName('email', $this->t('Invalid email address.'));
    }
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {
    $event_id = (int) $form_state->getValue('event_name'); 

    if (!$event_id) {
      $this->messenger()->addError($this->t('Invalid event selected.'));
      return;
    }

    // Store current time as DATETIME string
    $now = date('Y-m-d H:i:s');

    // Insert registration
    $this->database->insert('event_registration')
      ->fields([
        'name'     => $form_state->getValue('full_name'),
        'email'    => $form_state->getValue('email'),
        'college'  => $form_state->getValue('college'),
        'dept'     => $form_state->getValue('department'),
        'event_id' => $event_id,
        'created'  => $now,
      ])
      ->execute();

    // Prepare email parameters
    $mailManager = \Drupal::service('plugin.manager.mail');
    $module = 'event_registration';
    $key = 'registration_confirmation';
    $user_email = $form_state->getValue('email');
    $admin_email = 'admin@example.com'; // Replace with admin email or config

    $params['subject'] = 'Event Registration Confirmation';
    $params['message'] = "Hello " . $form_state->getValue('full_name') . ",\n\n" .
      "You have successfully registered for the event: " .
      $this->helper->getEventNameById($event_id) . " on " .
      $this->helper->getEventDateById($event_id) . ".\n\nThank you!";

    $langcode = \Drupal::currentUser()->getPreferredLangcode();
    $send = TRUE;

    // Send email to user
    $mailManager->mail($module, $key, $user_email, $langcode, $params, NULL, $send);

    // Send email to admin
    $mailManager->mail($module, $key, $admin_email, $langcode, $params, NULL, $send);

    $this->messenger()->addMessage($this->t('Registration submitted successfully. A confirmation email has been sent.'));
  }
}
