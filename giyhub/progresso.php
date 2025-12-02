<?php 
include 'includes/auth_check.php'; 
require_once 'includes/db_connect.php';
include 'includes/header.php'; 

// Fetch detailed progress
$user_id = $_SESSION['user_id'];
$progress = [];
try {
    $stmt = $pdo->prepare("
        SELECT 
            i.name as instrument_name, 
            i.type, 
            up.last_practiced, 
            COALESCE(SUM(pl.duration_minutes), 0) as total_minutes
        FROM user_progress up 
        JOIN instruments i ON up.instrument_id = i.id 
        LEFT JOIN practice_logs pl ON up.user_id = pl.user_id AND up.instrument_id = pl.instrument_id
        WHERE up.user_id = ?
        GROUP BY i.id, up.last_practiced
    ");
    $stmt->execute([$user_id]);
    $progress = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Handle error
}
?>
            <header class="header">
                <div class="page-title">
                    <h2>Seu Progresso</h2>
                    <p>Acompanhe sua evolução em cada instrumento</p>
                </div>
            </header>
            
            <div class="content-container" style="background: rgba(255,255,255,0.95); padding: 30px; border-radius: 10px;">
                <?php if (empty($progress)): ?>
                    <p style="text-align: center; color: #666;">Você ainda não iniciou nenhuma prática. Vá para <a href="instrumentos.php">Instrumentos</a> e comece agora!</p>
                <?php else: ?>
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="background: #f8f9fa; text-align: left;">
                                <th style="padding: 15px; border-bottom: 2px solid #eee;">Instrumento</th>
                                <th style="padding: 15px; border-bottom: 2px solid #eee;">Tipo</th>
                                <th style="padding: 15px; border-bottom: 2px solid #eee;">Tempo Total</th>
                                <th style="padding: 15px; border-bottom: 2px solid #eee;">Última Prática</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($progress as $p): 
                                $hours = floor($p['total_minutes'] / 60);
                                $minutes = $p['total_minutes'] % 60;
                                $time_str = "";
                                if ($hours > 0) $time_str .= "{$hours}h ";
                                $time_str .= "{$minutes}min";
                            ?>
                            <tr>
                                <td style="padding: 15px; border-bottom: 1px solid #eee; font-weight: bold; color: var(--primary-color);"><?php echo htmlspecialchars($p['instrument_name']); ?></td>
                                <td style="padding: 15px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($p['type']); ?></td>
                                <td style="padding: 15px; border-bottom: 1px solid #eee; font-weight: bold;"><?php echo $time_str; ?></td>
                                <td style="padding: 15px; border-bottom: 1px solid #eee;"><?php echo date('d/m/Y H:i', strtotime($p['last_practiced'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
<?php include 'includes/footer.php'; ?>
