<?php include __DIR__ . '/../includes/admin_header.php'; ?>
<?php
// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_ticket'])) {
    if (!validateCSRF()) { setFlash('error', 'Invalid request.'); redirect('support.php'); }
    $tid = (int) $_POST['ticket_id'];
    $tstatus = sanitize($_POST['status']);
    $allowed = ['open','in_progress','resolved'];
    if (!in_array($tstatus, $allowed)) $tstatus = 'open';

    $stmt = mysqli_prepare($conn, "UPDATE support_requests SET status=? WHERE id=?");
    mysqli_stmt_bind_param($stmt, "si", $tstatus, $tid);
    mysqli_stmt_execute($stmt);
    setFlash('success', 'Ticket updated.');
    redirect('support.php');
}

$tickets = mysqli_query($conn, "SELECT sr.*, u.name as guest_name, u.email as guest_email FROM support_requests sr JOIN users u ON sr.user_id=u.id ORDER BY sr.created_at DESC");
?>

<h2 style="margin-bottom:25px;">Support Tickets</h2>
<?php echo getFlash(); ?>

<div class="table-container">
    <table>
        <thead>
            <tr><th>#</th><th>Guest</th><th>Subject</th><th>Message</th><th>Status</th><th>Date</th></tr>
        </thead>
        <tbody>
        <?php $i=1; while ($t = mysqli_fetch_assoc($tickets)): ?>
            <tr>
                <td><?php echo $i++; ?></td>
                <td><?php echo e($t['guest_name']); ?><br><small style="color:var(--text-muted)"><?php echo e($t['guest_email']); ?></small></td>
                <td><?php echo e($t['subject']); ?></td>
                <td style="max-width:300px;"><?php echo e($t['message']); ?></td>
                <td>
                    <form method="POST" style="display:inline;">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="ticket_id" value="<?php echo $t['id']; ?>">
                        <input type="hidden" name="update_ticket" value="1">
                        <select name="status" onchange="this.form.submit()" style="padding:4px 8px;background:var(--card-bg);color:var(--text-primary);border:1px solid var(--card-border);border-radius:4px;font-size:0.8rem;">
                            <?php foreach(['open','in_progress','resolved'] as $s): ?>
                                <option value="<?php echo $s; ?>" <?php echo $t['status']===$s?'selected':''; ?>><?php echo ucfirst(str_replace('_',' ',$s)); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </td>
                <td><?php echo formatDate($t['created_at']); ?></td>
            </tr>
        <?php endwhile; ?>
        <?php if ($i === 1): ?>
            <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:30px;">No support tickets.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
