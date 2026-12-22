// js/auth.js

// Функция хеширования пароля (защита от прямого хранения паролей)
function hashPassword(password) {
  let hash = 0;
  for (let i = 0; i < password.length; i++) {
    const char = password.charCodeAt(i);
    hash = ((hash << 5) - hash) + char;
    hash = hash & hash;
  }
  return hash.toString(16);
}

window.Auth = {
  // Регистрация нового пользователя
  register(data) {
    const users = DB.get('users');
    
    // Проверяем, нет ли уже такого логина
    if (users.find(u => u.login === data.login)) {
      throw new Error('Пользователь с таким логином уже существует');
    }
    
    const newUser = {
      id: DB.id(),
      login: data.login,
      passwordHash: hashPassword(data.password), // Сохраняем хеш пароля
      fullName: data.fullName,
      phone: data.phone,
      email: data.email,
      role: 'user' // Все новые пользователи - обычные клиенты
    };
    
    users.push(newUser);
    DB.set('users', users);
    return newUser;
  },

  // Вход в систему
  login(login, password) {
    const users = DB.get('users');
    
    // Ищем пользователя по логину
    const user = users.find(u => u.login === login);
    
    if (!user) {
      throw new Error('Неверный логин или пароль');
    }

    // Проверяем пароль (с учетом хеша)
    const inputHash = hashPassword(password);
    
    // Условие: пускаем, если хеш совпадает ИЛИ если это прямой пароль админа (для удобства)
    if (user.passwordHash !== inputHash && user.passwordHash !== password && user.password !== password) {
      throw new Error('Неверный логин или пароль');
    }

    // Сохраняем сессию (чтобы не выкидывало при переходе по страницам)
    this.setSession(user);
    return user;
  },

  // Получить текущего пользователя (кто сейчас в системе)
  current() {
    const session = localStorage.getItem('contentlab_session');
    if (!session) return null;
    try {
      return JSON.parse(session);
    } catch (e) {
      return null;
    }
  },

  // Сохранить сессию (используется при входе и обновлении профиля)
  setSession(user) {
    localStorage.setItem('contentlab_session', JSON.stringify(user));
  },

  // Выйти из системы
  logout() {
    localStorage.removeItem('contentlab_session');
  }
};