<?php

namespace Drupal\event_registration\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminListingController extends ControllerBase {

  protected $database;

  public function __construct(Connection $database) {
    $this->database = $database;
  }

  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database')
    );
  }

  public function page(Request $request) {

    $output = '';

    // CSV export
    if ($request->query->get('export') == 'csv') {
      $rows = $this->database->select('event_registration','r')
        ->fields('r')
        ->execute()
        ->fetchAll(\PDO::FETCH_ASSOC);

      $csv = fopen('php://output','w');
      header('Content-Type: text/csv');
      header('Content-Disposition: attachment; filename="registrations.csv"');
      fputcsv($csv,array_keys((array)$rows[0]));
      foreach($rows as $row) {
        fputcsv($csv,(array)$row);
      }
      fclose($csv);
      exit;
    }

    // Filters
    $output .= '<h2>Event Registrations</h2>';
    $output .= '<a href="?export=csv">Export as CSV</a>';

    $rows = $this->database->select('event_registration','r')
      ->fields('r')
      ->execute()
      ->fetchAll();

    $output .= '<table border="1" cellpadding="5">';
    $output .= '<tr><th>Name</th><th>Email</th><th>College</th><th>Dept</th><th>Event ID</th><th>Submitted</th></tr>';
    foreach($rows as $row){
      $output .= "<tr>
        <td>{$row->name}</td>
        <td>{$row->email}</td>
        <td>{$row->college}</td>
        <td>{$row->dept}</td>
        <td>{$row->event_id}</td>
        <td>{$row->created}</td>
      </tr>";
    }
    $output .= '</table>';

    return [
      '#type'=>'markup',
      '#markup'=>$output,
    ];
  }

}
