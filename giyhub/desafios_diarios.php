<?php 
include 'includes/auth_check.php'; 
include 'includes/header.php'; 
?>

<style>
.challenges-container {
    max-width: 1000px;
    margin: 0 auto;
    padding: 20px;
}

.challenges-header {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    border-radius: 15px;
    padding: 30px;
    color: white;
    margin-bottom: 30px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
}

.challenges-header h1 {
    margin: 0 0 10px 0;
    font-size: 32px;
}

.timer-container {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 18px;
    margin-top: 15px;
    background: rgba(255,255,255,0.2);
    padding: 15px;
    border-radius: 10px;
}

.timer {
    font-weight: bold;
    font-size: 24px;
}

.challenges-grid {
    display: grid;
    gap: 20px;
}

.challenge-card {
    background: white;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    transition: transform 0.3s, box-shadow 0.3s;
}

.challenge-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.15);
}

.challenge-card.completed {
    background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%);
    border: 2px solid #4CAF50;
}

.challenge-header {
    display: flex;
    justify-content: space-between;
    align-items: start;
    margin-bottom: 15px;
}

.challenge-title {
    font-size: 20px;
    font-weight: bold;
    color: #333;
    margin: 0;
}

.challenge-xp {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 5px 15px;
    border-radius: 20px;
    font-weight: bold;
    font-size: 14px;
}

.challenge-description {
    color: #666;
    margin: 10px 0;
    font-size: 16px;
}

.progress-container {
    margin: 20px 0;
}

.progress-label {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
    font-size: 14px;
    color: #666;
}

.progress-bar-bg {
    background: #e0e0e0;
    border-radius: 10px;
    height: 20px;
    overflow: hidden;
}

.progress-bar-fill {
    background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
    height: 100%;
    border-radius: 10px;
    transition: width 0.5s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 12px;
    font-weight: bold;
}

.challenge-status {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 15px;
}

.status-icon {
    font-size: 24px;
}

.status-icon.completed {
    color: #4CAF50;
}

.status-icon.in-progress {
    color: #FF9800;
}

.loading {
    text-align: center;
    padding: 40px;
    color: #666;
}
</style>

<div class="challenges-container">
    <div class="challenges-header">
        <h1><i class="fas fa-calendar-day"></i> Desafios Diários</h1>
        <p>Complete os desafios de hoje para ganhar XP extra!</p>
        <div class="timer-container">
            <i class="fas fa-clock"></i>
            <span>Novos desafios em:</span>
            <span class="timer" id="countdown">Carregando...</span>
        </div>
    </div>
    
    <div class="challenges-grid" id="challengesGrid">
        <div class="loading">
            <i class="fas fa-spinner fa-spin" style="font-size: 40px; color: #667eea;"></i>
            <p>Carregando desafios...</p>
        </div>
    </div>
</div>

<script>
let countdownInterval;

// Carregar desafios
function loadChallenges() {
    fetch('api/get_daily_challenges.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderChallenges(data.challenges);
                startCountdown(data.time_until_reset.total_seconds);
            } else {
                document.getElementById('challengesGrid').innerHTML = 
                    '<div class="loading"><p>Erro ao carregar desafios</p></div>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('challengesGrid').innerHTML = 
                '<div class="loading"><p>Erro ao carregar desafios</p></div>';
        });
}

function renderChallenges(challenges) {
    const grid = document.getElementById('challengesGrid');
    grid.innerHTML = '';
    
    challenges.forEach(challenge => {
        const progress = parseInt(challenge.current_progress);
        const goal = parseInt(challenge.challenge_goal);
        const percentage = Math.min(100, Math.round((progress / goal) * 100));
        const isCompleted = progress >= goal;
        
        const card = document.createElement('div');
        card.className = 'challenge-card' + (isCompleted ? ' completed' : '');
        
        card.innerHTML = `
            <div class="challenge-header">
                <h3 class="challenge-title">${challenge.challenge_description}</h3>
                <div class="challenge-xp">+${challenge.xp_reward} XP</div>
            </div>
            
            <div class="progress-container">
                <div class="progress-label">
                    <span>Progresso</span>
                    <span><strong>${progress}</strong> / ${goal}</span>
                </div>
                <div class="progress-bar-bg">
                    <div class="progress-bar-fill" style="width: ${percentage}%">
                        ${percentage}%
                    </div>
                </div>
            </div>
            
            <div class="challenge-status">
                ${isCompleted ? 
                    '<i class="fas fa-check-circle status-icon completed"></i><span style="color: #4CAF50; font-weight: bold;">Concluído!</span>' :
                    '<i class="fas fa-hourglass-half status-icon in-progress"></i><span style="color: #666;">Em progresso...</span>'
                }
            </div>
        `;
        
        grid.appendChild(card);
    });
}

function startCountdown(seconds) {
    if (countdownInterval) {
        clearInterval(countdownInterval);
    }
    
    let remaining = seconds;
    
    function updateCountdown() {
        const hours = Math.floor(remaining / 3600);
        const minutes = Math.floor((remaining % 3600) / 60);
        const secs = remaining % 60;
        
        document.getElementById('countdown').textContent = 
            `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
        
        if (remaining <= 0) {
            clearInterval(countdownInterval);
            location.reload(); // Recarregar para pegar novos desafios
        }
        
        remaining--;
    }
    
    updateCountdown();
    countdownInterval = setInterval(updateCountdown, 1000);
}

// Atualizar progresso a cada 30 segundos
setInterval(() => {
    loadChallenges();
}, 30000);

// Carregar ao iniciar
loadChallenges();
</script>

<?php include 'includes/footer.php'; ?>
