<?php

namespace Drupal\event_registration\Service;

use Drupal\Core\Database\Connection;

class EventHelper {

  protected $database;

  public function __construct(Connection $database) {
    $this->database = $database;
  }

  /**
   * Get all categories from event_config table.
   */
  public function getCategories() {
    $query = $this->database->select('event_config', 'e')
      ->fields('e', ['category'])
      ->distinct();
    $result = $query->execute()->fetchCol();
    return array_combine($result, $result); // ['Online Workshop' => 'Online Workshop', ...]
  }

  /**
   * Get event dates for a category.
   */
  public function getDatesByCategory($category) {
    $query = $this->database->select('event_config', 'e')
      ->fields('e', ['event_date'])
      ->condition('category', $category)
      ->distinct();
    $result = $query->execute()->fetchCol();
    return array_combine($result, $result);
  }

  /**
   * Get events (id => name) for a category and date.
   */
  public function getEvents($category, $date) {
    $query = $this->database->select('event_config', 'e')
      ->fields('e', ['id', 'event_name'])
      ->condition('category', $category)
      ->condition('event_date', $date);
    $results = $query->execute()->fetchAll();
    $events = [];
    foreach ($results as $row) {
      $events[$row->id] = $row->event_name;
    }
    return $events;
  }

  /**
   * Get event name by event ID.
   */
  public function getEventNameById($id) {
    $query = $this->database->select('event_config', 'e')
      ->fields('e', ['event_name'])
      ->condition('id', $id)
      ->execute()
      ->fetchField();
    return $query;
  }

  /**
   * Get event date by event ID.
   */
  public function getEventDateById($id) {
    $query = $this->database->select('event_config', 'e')
      ->fields('e', ['event_date'])
      ->condition('id', $id)
      ->execute()
      ->fetchField();
    return $query;
  }
}
