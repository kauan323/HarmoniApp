<?php 
include 'includes/auth_check.php'; 
require_once 'includes/db_connect.php';
include 'includes/header.php'; 

$user_id = $_SESSION['user_id'];

// Fetch all challenges and user completion status
$stmt = $pdo->prepare("
    SELECT hc.*, 
           (SELECT COUNT(*) FROM user_home_challenges uhc WHERE uhc.challenge_id = hc.id AND uhc.user_id = ?) as is_completed
    FROM home_challenges hc
");
$stmt->execute([$user_id]);
$challenges = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

    <header class="header">
        <div class="page-title">
            <h2>Desafios em Casa</h2>
            <p>Complete tarefas para ganhar XP e evoluir</p>
        </div>
    </header>
    
    <div class="content-container" style="padding: 20px;">
        <div class="challenges-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px;">
            <?php foreach ($challenges as $challenge): ?>
            <div class="card challenge-card <?php echo $challenge['is_completed'] ? 'completed' : ''; ?>" style="position: relative; overflow: hidden;">
                <?php if ($challenge['is_completed']): ?>
                    <div style="position: absolute; top: 10px; right: 10px; color: #4CAF50; font-size: 24px;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                <?php endif; ?>
                
                <div class="card-header" style="display: flex; align-items: center; gap: 15px;">
                    <div class="challenge-icon" style="background: var(--primary-color); color: white; width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 24px;">
                        <i class="<?php echo htmlspecialchars($challenge['icon_class']); ?>"></i>
                    </div>
                    <div>
                        <h3 style="margin: 0; font-size: 18px;"><?php echo htmlspecialchars($challenge['title']); ?></h3>
                        <span style="font-size: 12px; color: #666; background: #eee; padding: 2px 8px; border-radius: 10px;">+<?php echo $challenge['xp_reward']; ?> XP</span>
                    </div>
                </div>
                
                <div class="card-content" style="margin-top: 15px;">
                    <p style="color: #555; margin-bottom: 20px;"><?php echo htmlspecialchars($challenge['description']); ?></p>
                    
                    <?php if (!$challenge['is_completed']): ?>
                        <button onclick="completeChallenge(<?php echo $challenge['id']; ?>, this)" class="btn btn-primary" style="width: 100%;">
                            Marcar como Concluído
                        </button>
                    <?php else: ?>
                        <button class="btn" disabled style="width: 100%; background: #e0e0e0; color: #888; cursor: default;">
                            Concluído
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
    function completeChallenge(challengeId, btn) {
        if (!confirm('Você realmente completou este desafio?')) return;
        
        const originalText = btn.innerText;
        btn.innerText = 'Salvando...';
        btn.disabled = true;
        
        fetch('api/complete_home_challenge.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ challenge_id: challengeId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update UI
                btn.innerText = 'Concluído';
                btn.style.background = '#e0e0e0';
                btn.style.color = '#888';
                
                // Add checkmark
                const card = btn.closest('.card');
                card.classList.add('completed');
                const checkmark = document.createElement('div');
                checkmark.style.position = 'absolute';
                checkmark.style.top = '10px';
                checkmark.style.right = '10px';
                checkmark.style.color = '#4CAF50';
                checkmark.style.fontSize = '24px';
                checkmark.innerHTML = '<i class="fas fa-check-circle"></i>';
                card.appendChild(checkmark);
                
                alert('Parabéns! Desafio completado.');
            } else {
                alert('Erro: ' + data.message);
                btn.innerText = originalText;
                btn.disabled = false;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            btn.innerText = originalText;
            btn.disabled = false;
        });
    }
    </script>

<?php include 'includes/footer.php'; ?>
