<?php
/**
 * SkillSphere Academy - Notification Helpers
 * Renders the notification bell + dropdown shared across all three dashboards.
 */

function getUnreadNotificationCount(int $userId): int {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT COUNT(*) c FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    return (int)$stmt->fetch()['c'];
}

function getRecentNotifications(int $userId, int $limit = 8): array {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?");
    $stmt->bindValue(1, $userId, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Renders the bell icon + dropdown markup. Expects to be called from within
 * a dashboard topbar where currentUserId() is available.
 */
function renderNotificationBell(): void {
    $uid = currentUserId();
    $unread = getUnreadNotificationCount($uid);
    $items = getRecentNotifications($uid);
    ?>
    <div class="notif-wrap" id="notifWrap">
      <button class="notif-bell" id="notifBellBtn" type="button" aria-label="Notifications">
        &#128276;
        <?php if ($unread > 0): ?><span class="notif-dot"><?= $unread > 9 ? '9+' : $unread ?></span><?php endif; ?>
      </button>
      <div class="notif-dropdown" id="notifDropdown">
        <div class="notif-dropdown-head">
          <strong>Notifications</strong>
          <?php if ($unread > 0): ?><button class="notif-mark-all" id="notifMarkAllBtn">Mark all read</button><?php endif; ?>
        </div>
        <div class="notif-list">
          <?php if (empty($items)): ?>
            <div class="notif-empty">No notifications yet.</div>
          <?php else: ?>
            <?php foreach ($items as $n): ?>
              <div class="notif-item <?= $n['is_read'] ? '' : 'unread' ?>">
                <div class="notif-title"><?= sanitize($n['title']) ?></div>
                <div class="notif-msg"><?= sanitize($n['message']) ?></div>
                <div class="notif-time"><?= timeAgo($n['created_at']) ?></div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <script>
    (function () {
      var wrap = document.getElementById('notifWrap');
      var btn = document.getElementById('notifBellBtn');
      var dropdown = document.getElementById('notifDropdown');
      var markAllBtn = document.getElementById('notifMarkAllBtn');
      if (!btn) return;

      btn.addEventListener('click', function (e) {
        e.stopPropagation();
        dropdown.classList.toggle('open');
      });
      document.addEventListener('click', function (e) {
        if (wrap && !wrap.contains(e.target)) dropdown.classList.remove('open');
      });
      if (markAllBtn) {
        markAllBtn.addEventListener('click', function () {
          ssaApi('<?= BASE_URL ?>/api/notifications-mark-read.php', 'POST', {}).then(function () {
            window.location.reload();
          });
        });
      }
    })();
    </script>
    <?php
}
