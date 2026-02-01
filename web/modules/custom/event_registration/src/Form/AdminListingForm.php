<?php

namespace Drupal\event_registration\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Database\Connection;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\event_registration\Service\EventHelper;

class AdminListingForm extends FormBase {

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
    return 'admin_listing_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state) {

    // Event Date dropdown
    $form['event_date'] = [
      '#type' => 'select',
      '#title' => 'Event Date',
      '#options' => $this->helper->getDatesByCategory(''),
      '#ajax' => [
        'callback' => '::updateEventDropdown',
        'wrapper' => 'event-wrapper',
      ],
    ];

    // Event Name dropdown wrapper
    $form['event_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'event-wrapper'],
    ];

    $date = $form_state->getValue('event_date');
    $events = $date ? $this->helper->getEvents('', $date) : [];

    $form['event_wrapper']['event_name'] = [
      '#type' => 'select',
      '#title' => 'Event Name',
      '#options' => $events,
      '#ajax' => [
        'callback' => '::updateTable',
        'wrapper' => 'table-wrapper',
      ],
    ];

    // Table wrapper
    $form['table_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'table-wrapper'],
    ];

    $form['table_wrapper']['table'] = [
      '#markup' => $this->buildTable($form_state),
    ];

    // CSV Export Button
    $form['csv'] = [
      '#type' => 'submit',
      '#value' => 'Export CSV',
      '#submit' => ['::exportCsv'],
    ];

    return $form;
  }

  // AJAX callbacks
  public function updateEventDropdown(array &$form, FormStateInterface $form_state) {
    return $form['event_wrapper'];
  }

  public function updateTable(array &$form, FormStateInterface $form_state) {
    $form['table_wrapper']['table']['#markup'] = $this->buildTable($form_state);
    return $form['table_wrapper'];
  }

  // Build table with Event Name instead of ID
  private function buildTable(FormStateInterface $form_state) {
    $date = $form_state->getValue('event_date');
    $event_id = $form_state->getValue(['event_wrapper', 'event_name']);

    $query = $this->database->select('event_registration', 'r')
      ->fields('r');

    if ($event_id) {
      $query->condition('event_id', $event_id);
    } elseif ($date) {
      $query->join('event_config', 'e', 'r.event_id=e.id');
      $query->condition('e.event_date', $date);
    }

    $results = $query->execute()->fetchAll();

    if (empty($results)) {
      return '<p>No registrations found.</p>';
    }

    $table = '<table border="1" cellpadding="5">';
    $table .= '<tr><th>Name</th><th>Email</th><th>College</th><th>Dept</th><th>Event</th><th>Submitted</th></tr>';

    foreach ($results as $row) {
      // Fetch Event Name from event_config
      $event_name = $this->database->select('event_config', 'e')
        ->fields('e', ['event_name'])
        ->condition('id', $row->event_id)
        ->execute()
        ->fetchField();

      $table .= "<tr>
        <td>{$row->name}</td>
        <td>{$row->email}</td>
        <td>{$row->college}</td>
        <td>{$row->dept}</td>
        <td>{$event_name}</td>
        <td>{$row->created}</td>
      </tr>";
    }

    $table .= '</table>';
    return $table;
  }

  public function validateForm(array &$form, FormStateInterface $form_state) {}

  public function submitForm(array &$form, FormStateInterface $form_state) {}

  public function exportCsv(array &$form, FormStateInterface $form_state) {
    $date = $form_state->getValue('event_date');
    $event_id = $form_state->getValue(['event_wrapper', 'event_name']);

    $query = $this->database->select('event_registration', 'r')
      ->fields('r');

    if ($event_id) {
      $query->condition('event_id', $event_id);
    } elseif ($date) {
      $query->join('event_config', 'e', 'r.event_id=e.id');
      $query->condition('e.event_date', $date);
    }

    $rows = $query->execute()->fetchAll(\PDO::FETCH_ASSOC);

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="registrations.csv"');

    $csv = fopen('php://output', 'w');

    if (!empty($rows)) {
      // Replace event_id with Event Name in CSV
      foreach ($rows as &$row) {
        $event_name = $this->database->select('event_config', 'e')
          ->fields('e', ['event_name'])
          ->condition('id', $row['event_id'])
          ->execute()
          ->fetchField();
        $row['event_name'] = $event_name;
        unset($row['event_id']); // remove numeric ID
      }

      fputcsv($csv, array_keys($rows[0]));
      foreach ($rows as $row) fputcsv($csv, $row);
    }

    fclose($csv);
    exit;
  }
}
