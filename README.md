# Drupal 10 – Event Registration Custom Module

This project is a custom Drupal 10 module that allows administrators to create events and users to register for those events. It also provides an admin listing page with CSV export and email notification on successful registration.

---

## Installation Steps

1. Install Drupal 10 using Composer.
2. Copy the custom module folder into:

   web/modules/custom/event_registration

3. Import the SQL file `event_registration.sql` into your Drupal database using phpMyAdmin:
   - Open phpMyAdmin
   - Select your Drupal database
   - Click Import
   - Choose `event_registration.sql`
   - Click Go

4. Enable the module:
   - Go to: `/admin/modules`
   - Enable **Event Registration**

5. Configure SMTP for email notifications:
   - Go to: `/admin/config/system/smtp`
   - Enter SMTP details and save.

---

## URLs of Forms and Admin Pages

| Purpose | URL |
|--------|-----|
| Create Event (Admin) | `/admin/event-config` |
| Event Registration Form (User) | `/event-register` |
| Admin Registrations Listing | `/admin/event-registrations` |

---

## Database Tables

### `event_config`
Stores event details created by admin.

- id (Primary Key)
- event_name
- category
- reg_start
- reg_end
- event_date

### `event_registration`
Stores user registrations.

- id (Primary Key)
- name
- email
- college
- dept
- event_id (References event_config.id)
- created (Date and time of registration)

---

## Validation Logic

- Registration end date cannot be before start date.
- Users cannot register multiple times for the same event with the same email.
- Proper validation on email and text fields.
- Only active events within registration dates are shown in the registration form.

---

## Email Logic

- Confirmation email is sent to the user after successful registration.
- Notification email is sent to the admin.
- Email functionality depends on SMTP configuration.
- If SMTP is not configured, the form will still work without errors.

---

## Important Notes

- The file `event_registration.sql` must be imported before using the module.
- `composer.json`, `composer.lock`, custom module directory, SQL file, and this README are included as per submission requirements.
