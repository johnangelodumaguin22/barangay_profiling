<?php
/**
 * Staff › Dashboard — landing page after sign-in for Admin, Punong Barangay, Secretary and Staff.
 *
 * Everything is computed live from `residents` and `households` (active residents only):
 *  - Greeting + census progress (households profiled this year)
 *  - 8 stat cards: population, households, voters, 4Ps households, youth, seniors, PWD,
 *    qualified-but-not-registered voters
 *  - Population per purok (bar chart) and sector distribution
 *  - Recently registered residents
 *
 * Age is always calculated from birth_date, so the numbers never go stale.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/staff_layout.php';

require_role(...STAFF_ROLES);

$pdo = db();

/* =========================================================
   Helpers
   ========================================================= */
function pct(int|float $part, int|float $whole): float
{
    return $whole > 0 ? round($part / $whole * 100, 1) : 0.0;
}

function pct_text(float $p): string
{
    return rtrim(rtrim(number_format($p, 1), '0'), '.') . '%';
}

/** "Magandang umaga / tanghali / hapon / gabi" by the current hour. */
function greeting(): string
{
    $h = (int)date('G');
    return match (true) {
        $h >= 5 && $h < 12  => 'Magandang umaga',
        $h === 12           => 'Magandang tanghali',
        $h >= 13 && $h < 18 => 'Magandang hapon',
        default             => 'Magandang gabi',
    };
}

/* Shared SQL pieces */
const AGE = 'TIMESTAMPDIFF(YEAR, r.birth_date, CURDATE())';
// Philippine voter qualification: 18+ and living in the barangay for at least 6 months
const QUALIFIED_NOT_REGISTERED = '(' . AGE . ' >= 18 AND r.is_registered_voter = 0
    AND (r.residency_since IS NULL OR r.residency_since <= CURDATE() - INTERVAL 6 MONTH))';

/* =========================================================
   Data
   ========================================================= */
$monthStart = date('Y-m-01');
$yearStart  = date('Y-01-01');
$censusYear = date('Y');

// --- People
$stmt = $pdo->prepare(
    'SELECT COUNT(*)                                                  AS total,
            COALESCE(SUM(r.created_at >= ?), 0)                       AS new_month,
            COALESCE(SUM(r.is_registered_voter), 0)                   AS voters,
            COALESCE(SUM(' . AGE . ' BETWEEN 15 AND 30), 0)           AS youth,
            COALESCE(SUM(' . AGE . ' BETWEEN 15 AND 30 AND r.is_out_of_school_youth), 0) AS osy,
            COALESCE(SUM(' . AGE . ' >= 60), 0)                       AS seniors,
            COALESCE(SUM(' . AGE . ' >= 60 AND r.is_social_pensioner), 0) AS pensioners,
            COALESCE(SUM(r.is_pwd), 0)                                AS pwd,
            COALESCE(SUM(r.is_pwd AND r.pwd_id_no IS NOT NULL), 0)    AS pwd_id,
            COALESCE(SUM(' . QUALIFIED_NOT_REGISTERED . '), 0)        AS qualified,
            COALESCE(SUM(r.is_4ps_member), 0)                         AS fourps_members,
            COALESCE(SUM(r.is_solo_parent), 0)                        AS solo
       FROM residents r
      WHERE r.status = \'active\''
);
$stmt->execute([$monthStart]);
$p = array_map('intval', $stmt->fetch());

// --- Households
$stmt = $pdo->prepare(
    'SELECT COUNT(*)                                   AS total,
            COALESCE(SUM(created_at >= ?), 0)          AS new_month,
            COALESCE(SUM(is_4ps), 0)                   AS fourps,
            COALESCE(SUM(last_profiled_at >= ?), 0)    AS profiled
       FROM households'
);
$stmt->execute([$monthStart, $yearStart]);
$h = array_map('intval', $stmt->fetch());
$profiledPct = pct($h['profiled'], $h['total']);
$remaining   = max(0, $h['total'] - $h['profiled']);

// --- Population per purok (in the order of the PUROKS list; barangay-wide option excluded)
$perPurok = array_fill_keys(array_values(array_filter(PUROKS, fn ($x) => !str_starts_with($x, 'All '))), 0);
foreach ($pdo->query(
    "SELECT h.purok, COUNT(*) AS n
       FROM residents r JOIN households h ON h.id = r.household_id
      WHERE r.status = 'active'
      GROUP BY h.purok"
) as $row) {
    $perPurok[$row['purok']] = (int)$row['n'];
}
$maxPurok = max([1, ...array_values($perPurok)]);

// --- Sector distribution (share of total population)
$sectors = [
    ['Registered Voters',        $p['voters'],         'sector--purple'],
    ['Youth (15–30)',            $p['youth'],          'sector--amber'],
    ['4Ps Members',              $p['fourps_members'], 'sector--pink'],
    ['Senior Citizens',          $p['seniors'],        'sector--blue'],
    ['Persons with Disability',  $p['pwd'],            'sector--teal'],
    ['Solo Parents',             $p['solo'],           'sector--gray'],
];

// --- Recently registered residents
$recent = $pdo->query(
    'SELECT r.id, r.first_name, r.last_name, r.suffix, r.sex, r.occupation, r.created_at,
            r.is_registered_voter, r.is_4ps_member, r.is_pwd, r.is_solo_parent,
            ' . AGE . ' AS age, ' . QUALIFIED_NOT_REGISTERED . ' AS qualified,
            h.purok, h.household_no
       FROM residents r LEFT JOIN households h ON h.id = r.household_id
      WHERE r.status = \'active\'
      ORDER BY r.created_at DESC, r.id DESC
      LIMIT 5'
)->fetchAll();

/** Sector tags shown in the table. */
function resident_tags(array $r): array
{
    $tags = [];
    if ($r['is_registered_voter']) $tags[] = ['Voter', 'tag--purple'];
    if ($r['qualified'])           $tags[] = ['Qualified Voter', 'tag--green'];
    if ($r['age'] >= 15 && $r['age'] <= 30) $tags[] = ['Youth', 'tag--amber'];
    if ($r['age'] >= 60)           $tags[] = ['Senior', 'tag--blue'];
    if ($r['is_4ps_member'])       $tags[] = ['4Ps', 'tag--pink'];
    if ($r['is_pwd'])              $tags[] = ['PWD', 'tag--teal'];
    if ($r['is_solo_parent'])      $tags[] = ['Solo Parent', 'tag--gray'];
    return $tags;
}

// --- Greeting name
$stmt = $pdo->prepare('SELECT first_name FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$firstName = $stmt->fetchColumn() ?: explode(' ', $_SESSION['full_name'] ?? '')[0];

$newText = fn (int $n) => $n > 0 ? '+' . number_format($n) . ' new this month' : 'No new records this month';

/* =========================================================
   View
   ========================================================= */
staff_page_start('Dashboard', 'Overview of barangay population and sectors', 'dashboard');
?>

<!-- ===================== GREETING / CENSUS ===================== -->
<section class="welcome-banner" aria-labelledby="greetTitle">
  <div class="welcome-banner__text">
    <h2 id="greetTitle"><?= e(greeting()) ?>, <?= e($firstName) ?>!</h2>
    <p>
      <?php if ($h['total']): ?>
        Barangay Census <?= $censusYear ?> — <?= number_format($h['profiled']) ?> of <?= number_format($h['total']) ?>
        households profiled (<?= round($profiledPct) ?>%).
        <?= $remaining ? number_format($remaining) . ' household' . ($remaining > 1 ? 's' : '') . ' remaining.' : 'All households are profiled!' ?>
      <?php else: ?>
        Barangay Census <?= $censusYear ?> — no households profiled yet. Start by adding the first household.
      <?php endif; ?>
    </p>
    <div class="progress" role="progressbar" aria-label="Census progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= round($profiledPct) ?>">
      <span style="width: <?= $profiledPct ?>%"></span>
    </div>
  </div>
  <button type="button" class="btn btn--gold" data-soon="Household profiling"><?= icon('plus') ?> Continue Profiling</button>
</section>

<!-- ===================== STAT CARDS ===================== -->
<section class="stats stats--staff" aria-label="Population summary">
  <?php
  $cards = [
      ['Total Population', $p['total'], 'users', 'blue', $newText($p['new_month']), $p['new_month'] ? 'text-green' : ''],
      ['Households', $h['total'], 'home', 'green', $newText($h['new_month']), $h['new_month'] ? 'text-green' : ''],
      ['Registered Voters', $p['voters'], 'vote', 'purple', pct_text(pct($p['voters'], $p['total'])) . ' of population', ''],
      ['4Ps Households', $h['fourps'], 'heart', 'pink', pct_text(pct($h['fourps'], $h['total'])) . ' of households', ''],
      ['Youth (15–30)', $p['youth'], 'cap', 'amber', number_format($p['osy']) . ' out-of-school youth', $p['osy'] ? 'text-amber' : ''],
      ['Senior Citizens', $p['seniors'], 'user', 'sky', number_format($p['pensioners']) . ' social pensioners', ''],
      ['Persons with Disability', $p['pwd'], 'access', 'teal', number_format($p['pwd_id']) . ' with PWD ID', ''],
      ['Qualified, Not Registered', $p['qualified'], 'alert', 'red', $p['qualified'] ? 'Encourage voter registration' : 'Everyone qualified is registered', $p['qualified'] ? 'text-red' : 'text-green'],
  ];
  foreach ($cards as [$label, $value, $ico, $color, $sub, $subClass]): ?>
    <article class="stat">
      <div class="stat__head"><p class="stat__label"><?= e($label) ?></p><span class="stat__icon stat__icon--<?= $color ?>"><?= icon($ico) ?></span></div>
      <p class="stat__value"><?= number_format($value) ?></p>
      <p class="stat__sub <?= $subClass ?>"><?= e($sub) ?></p>
    </article>
  <?php endforeach; ?>
</section>

<div class="grid">
  <!-- ===================== POPULATION PER PUROK ===================== -->
  <section class="panel" aria-labelledby="purokTitle">
    <header class="panel__head">
      <div><h2 id="purokTitle">Population per Purok</h2><p>Based on profiled residents</p></div>
      <span class="badge badge--blue"><?= $censusYear ?> Census</span>
    </header>
    <?php if ($p['total']): ?>
      <div class="bars" role="img" aria-label="Population per purok: <?= e(implode(', ', array_map(fn ($k, $v) => "$k $v", array_keys($perPurok), $perPurok))) ?>">
        <?php foreach ($perPurok as $purok => $n): ?>
          <div class="bars__col<?= $n === $maxPurok ? ' is-max' : '' ?>">
            <span class="bars__value"><?= number_format($n) ?></span>
            <span class="bars__bar" style="height: <?= max(2, round($n / $maxPurok * 100)) ?>%"></span>
            <span class="bars__label"><?= e($purok) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="empty"><?= icon('users') ?><p><strong>No residents profiled yet</strong><br>The chart fills in as residents are added.</p></div>
    <?php endif; ?>
  </section>

  <!-- ===================== SECTOR DISTRIBUTION ===================== -->
  <section class="panel" aria-labelledby="sectorTitle">
    <header class="panel__head">
      <div><h2 id="sectorTitle">Sector Distribution</h2><p>Share of total population</p></div>
    </header>
    <ul class="sectors">
      <?php foreach ($sectors as [$label, $n, $cls]): $sp = pct($n, $p['total']); ?>
        <li class="sector <?= $cls ?>">
          <div class="sector__row">
            <span><?= e($label) ?></span>
            <strong><?= number_format($n) ?> · <?= pct_text($sp) ?></strong>
          </div>
          <div class="sector__track"><span style="width: <?= $sp ?>%"></span></div>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
</div>

<!-- ===================== RECENTLY REGISTERED ===================== -->
<section class="panel panel--recent" aria-labelledby="recentTitle">
  <header class="panel__head">
    <div><h2 id="recentTitle">Recently Registered Residents</h2><p>Latest additions to the barangay masterlist</p></div>
    <button type="button" class="btn btn--outline btn--sm" data-soon="Residents list">View All</button>
  </header>
  <?php if ($recent): ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th scope="col">Resident</th><th scope="col">Age / Sex</th><th scope="col">Purok</th>
            <th scope="col">Household No.</th><th scope="col">Sectors</th><th scope="col">Date Added</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recent as $i => $r):
            $name = trim($r['first_name'] . ' ' . $r['last_name'] . ' ' . ($r['suffix'] ?? '')); ?>
            <tr>
              <td>
                <div class="person">
                  <span class="avatar avatar--c<?= $i % 5 ?>"><?= e(initials($r['first_name'] . ' ' . $r['last_name'])) ?></span>
                  <div><p class="person__name"><?= e($name) ?></p><p class="person__sub"><?= e($r['occupation'] ?: '—') ?></p></div>
                </div>
              </td>
              <td class="nowrap"><?= (int)$r['age'] ?> / <?= e($r['sex']) ?></td>
              <td class="nowrap"><?= e($r['purok'] ?? '—') ?></td>
              <td class="nowrap"><?= e($r['household_no'] ?? '—') ?></td>
              <td>
                <div class="tags">
                  <?php foreach (resident_tags($r) as [$t, $c]): ?><span class="tag <?= $c ?>"><?= e($t) ?></span><?php endforeach; ?>
                  <?php if (!resident_tags($r)): ?><span class="muted">—</span><?php endif; ?>
                </div>
              </td>
              <td class="nowrap"><?= e(date('M j, Y', strtotime($r['created_at']))) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="empty"><?= icon('users') ?><p><strong>No residents yet</strong><br>Newly profiled residents will appear here.</p></div>
  <?php endif; ?>
</section>

<?php staff_page_end(); ?>
