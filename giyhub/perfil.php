<?php 
include 'includes/auth_check.php'; 
require_once 'includes/db_connect.php';

$user_id = $_SESSION['user_id'];

// Buscar dados do usuário
try {
    $stmt = $pdo->prepare("SELECT name, email, bio, avatar_path, xp, level, created_at FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    // Estatísticas
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(DISTINCT pl.instrument_id) as instruments_count,
            COALESCE(SUM(pl.duration_minutes) / 60, 0) as total_hours,
            COUNT(DISTINCT ul.lesson_id) as lessons_completed,
            COUNT(DISTINCT ua.achievement_id) as achievements_count
        FROM users u
        LEFT JOIN practice_logs pl ON u.id = pl.user_id
        LEFT JOIN user_lessons ul ON u.id = ul.user_id
        LEFT JOIN user_achievements ua ON u.id = ua.user_id
        WHERE u.id = ?
    ");
    $stmt->execute([$user_id]);
    $stats = $stmt->fetch();
    
    // Dias desde cadastro
    $created = new DateTime($user['created_at']);
    $now = new DateTime();
    $days_since_join = $created->diff($now)->days;
    
} catch (PDOException $e) {
    $user = ['name' => 'Usuário', 'email' => '', 'bio' => '', 'avatar_path' => null, 'xp' => 0, 'level' => 1];
    $stats = ['instruments_count' => 0, 'total_hours' => 0, 'lessons_completed' => 0, 'achievements_count' => 0];
    $days_since_join = 0;
}

include 'includes/header.php'; 
?>

<style>
.profile-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

.profile-header-section {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 15px;
    padding: 40px;
    color: white;
    margin-bottom: 30px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
}

.profile-top {
    display: flex;
    align-items: center;
    gap: 30px;
    margin-bottom: 30px;
}

.avatar-container {
    position: relative;
}

.profile-avatar-large {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    border: 5px solid white;
    object-fit: cover;
    background: rgba(255,255,255,0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 60px;
    font-weight: bold;
    box-shadow: 0 5px 20px rgba(0,0,0,0.3);
}

.avatar-upload-btn {
    position: absolute;
    bottom: 5px;
    right: 5px;
    background: white;
    color: #667eea;
    border: none;
    border-radius: 50%;
    width: 40px;
    height: 40px;
    cursor: pointer;
    box-shadow: 0 2px 10px rgba(0,0,0,0.2);
    transition: transform 0.2s;
}

.avatar-upload-btn:hover {
    transform: scale(1.1);
}

.profile-info {
    flex: 1;
}

.profile-name {
    font-size: 32px;
    font-weight: bold;
    margin: 0 0 10px 0;
}

.profile-bio {
    font-size: 16px;
    opacity: 0.9;
    margin: 10px 0;
    line-height: 1.5;
}

.profile-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.stat-box {
    background: rgba(255,255,255,0.2);
    padding: 15px;
    border-radius: 10px;
    text-align: center;
}

.stat-value {
    font-size: 28px;
    font-weight: bold;
    margin-bottom: 5px;
}

.stat-label {
    font-size: 14px;
    opacity: 0.9;
}

.profile-content {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 30px;
}

.profile-card {
    background: white;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.profile-card h3 {
    margin-top: 0;
    color: #667eea;
    display: flex;
    align-items: center;
    gap: 10px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
    color: #333;
}

.form-group input,
.form-group textarea {
    width: 100%;
    padding: 12px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-size: 14px;
    transition: border-color 0.3s;
}

.form-group input:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #667eea;
}

.form-group textarea {
    resize: vertical;
    min-height: 100px;
}



.btn-save {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    padding: 12px 30px;
    border-radius: 8px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
    transition: transform 0.2s;
}

.btn-save:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
}

@media (max-width: 768px) {
    .profile-content {
        grid-template-columns: 1fr;
    }
    
    .profile-top {
        flex-direction: column;
        text-align: center;
    }
}
</style>

<div class="profile-container">
    <!-- Header Section -->
    <div class="profile-header-section">
        <div class="profile-top">
            <div class="avatar-container">
                <?php if ($user['avatar_path']): ?>
                    <img src="<?php echo htmlspecialchars($user['avatar_path']); ?>" alt="Avatar" class="profile-avatar-large" id="avatarPreview">
                <?php else: ?>
                    <div class="profile-avatar-large" id="avatarPreview">
                        <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                    </div>
                <?php endif; ?>
                <button class="avatar-upload-btn" onclick="document.getElementById('avatarInput').click()">
                    <i class="fas fa-camera"></i>
                </button>
                <input type="file" id="avatarInput" accept="image/jpeg,image/png,image/jpg" style="display: none;">
            </div>
            
            <div class="profile-info">
                <h1 class="profile-name"><?php echo htmlspecialchars($user['name']); ?></h1>
                <div style="font-size: 18px; opacity: 0.9;">
                    <i class="fas fa-star"></i> Nível <?php echo $user['level']; ?> • <?php echo $user['xp']; ?> XP
                </div>
                <p class="profile-bio" id="displayBio">
                    <?php echo $user['bio'] ? htmlspecialchars($user['bio']) : 'Adicione uma bio para contar um pouco sobre você!'; ?>
                </p>
                <div style="font-size: 14px; opacity: 0.8; margin-top: 10px;">
                    <i class="fas fa-calendar"></i> Membro há <?php echo $days_since_join; ?> dias
                </div>
            </div>
        </div>
        
        <div class="profile-stats-grid">
            <div class="stat-box">
                <div class="stat-value"><?php echo round($stats['total_hours'], 1); ?>h</div>
                <div class="stat-label">Horas de Prática</div>
            </div>
            <div class="stat-box">
                <div class="stat-value"><?php echo $stats['instruments_count']; ?></div>
                <div class="stat-label">Instrumentos</div>
            </div>
            <div class="stat-box">
                <div class="stat-value"><?php echo $stats['lessons_completed']; ?></div>
                <div class="stat-label">Aulas Concluídas</div>
            </div>
            <div class="stat-box">
                <div class="stat-value"><?php echo $stats['achievements_count']; ?></div>
                <div class="stat-label">Conquistas</div>
            </div>
        </div>
    </div>
    
    <!-- Content Grid -->
    <div class="profile-content">
        <!-- Edit Profile Card -->
        <div class="profile-card">
            <h3><i class="fas fa-user-edit"></i> Editar Perfil</h3>
            <form id="profileForm">
                <div class="form-group">
                    <label for="name">Nome Completo</label>
                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                    <small style="color: #666;">O e-mail não pode ser alterado</small>
                </div>
                
                <div class="form-group">
                    <label for="bio">Bio</label>
                    <textarea id="bio" name="bio" placeholder="Conte um pouco sobre você..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                    <small style="color: #666;">Máximo 500 caracteres</small>
                </div>
                
                <button type="submit" class="btn-save">
                    <i class="fas fa-save"></i> Salvar Alterações
                </button>
            </form>
        </div>
        

    </div>
</div>

<script>
// Upload de Avatar
document.getElementById('avatarInput').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (!file) return;
    
    // Preview
    const reader = new FileReader();
    reader.onload = function(e) {
        const preview = document.getElementById('avatarPreview');
        if (preview.tagName === 'IMG') {
            preview.src = e.target.result;
        } else {
            const img = document.createElement('img');
            img.src = e.target.result;
            img.className = 'profile-avatar-large';
            img.id = 'avatarPreview';
            preview.parentNode.replaceChild(img, preview);
        }
    };
    reader.readAsDataURL(file);
    
    // Upload
    const formData = new FormData();
    formData.append('avatar', file);
    
    fetch('api/upload_avatar.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Avatar atualizado com sucesso!');
        } else {
            alert('Erro: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Erro ao fazer upload do avatar');
    });
});

// Editar Perfil
document.getElementById('profileForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const name = document.getElementById('name').value;
    const bio = document.getElementById('bio').value;
    
    fetch('api/update_profile.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ name, bio })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.querySelector('.profile-name').textContent = data.name;
            document.getElementById('displayBio').textContent = data.bio || 'Adicione uma bio para contar um pouco sobre você!';
            alert('Perfil atualizado com sucesso!');
        } else {
            alert('Erro: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Erro ao atualizar perfil');
    });
});


</script>

<?php include 'includes/footer.php'; ?>
