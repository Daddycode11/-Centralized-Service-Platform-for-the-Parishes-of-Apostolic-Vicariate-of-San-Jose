<?php
// Parishioner Event Calendar Page
// Shows all parish events in a calendar view (read-only for parishioners)
$page_id = 'events';
$page_title = 'Parish Events';
include '../includes/layout.php';
?>
<div class="sec-head">
  <div class="sec-head-left">
    <div class="sec-tag">Parish Events</div>
    <h1 class="sec-title">Upcoming Events</h1>
    <p class="sec-sub">View all upcoming parish events. For more details, contact the parish office.</p>
  </div>
</div>
<div id="calendar"></div>
<link rel="stylesheet" href="../assets/css/fullcalendar.min.css">
<script src="../assets/js/fullcalendar.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  var calendarEl = document.getElementById('calendar');
  var calendar = new FullCalendar.Calendar(calendarEl, {
    initialView: 'dayGridMonth',
    events: {
      url: '../admin/loads/events.php',
      method: 'GET',
      failure: function() {
        alert('There was an error while fetching events!');
      }
    },
    eventClick: function(info) {
      alert('Event: ' + info.event.title + '\n' + info.event.extendedProps.description);
    }
  });
  calendar.render();
});
</script>
<?php include '../includes/layout_footer.php'; ?>
