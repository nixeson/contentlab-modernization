// js/db.js

window.DB = {
  // Получить данные из хранилища
  get(key) {
    try {
      const data = localStorage.getItem('contentlab_' + key);
      return data ? JSON.parse(data) : [];
    } catch (e) {
      return [];
    }
  },

  // Сохранить данные в хранилище
  set(key, data) {
    localStorage.setItem('contentlab_' + key, JSON.stringify(data));
  },

  // Генерация уникального ID
  id() {
    return Date.now().toString(36) + Math.random().toString(36).substr(2);
  },

  // Инициализация базы данных при первом запуске
  init() {
    // 1. Создаем администратора, если его нет
    let users = this.get('users');
    if (!Array.isArray(users)) users = [];
    
    // Ищем админа по логину
    const adminExists = users.find(u => u.login === 'admin');
    if (!adminExists) {
      users.push({
        id: 'admin_1',
        login: 'admin',
        password: 'admin12345', // Прямой пароль для надежного входа
        role: 'admin',
        fullName: 'Главный Администратор',
        phone: '+7(999)000-00-00',
        email: 'admin@contentlab.ru'
      });
      this.set('users', users);
    }

    // 2. Создаем тестовые залы
    if (this.get('halls').length === 0) {
      this.set('halls', [
        { 
          id: 'h1', name: 'Зал с циклорамой', basePrice: 2500, 
          desc: 'Идеален для предметной и fashion-съёмки', 
          image: 'images/photo_2026-12-04_08-51-14.jpg', 
          area: '80 кв.м.', height: '4.5 м', 
          equipment: 'Циклорама, студийный свет, софтбоксы', 
          rules: 'Без обуви на циклораме, не более 5 человек' 
        },
        { 
          id: 'h2', name: 'Неоновая комната', basePrice: 3000, 
          desc: 'RGB-свет и дым-машина', 
          image: 'images/photo_2026-12-04_08-51-24.jpg', 
          area: '50 кв.м.', height: '3 м', 
          equipment: 'RGB-свет, дым-машина, вентиляция', 
          rules: 'Запрещено использование открытого огня' 
        },
        { 
          id: 'h3', name: 'Интерьерный зал', basePrice: 2200, 
          desc: 'Уютные фотозоны и мягкий свет', 
          image: 'images/photo_2026-12-04_08-51-32.jpg', 
          area: '60 кв.м.', height: '3.2 м', 
          equipment: 'Мягкий свет, мебель, реквизит', 
          rules: 'Бережное отношение к мебели' 
        }
      ]);
    }

    // 3. Создаем дополнительные услуги
    if (this.get('services').length === 0) {
      this.set('services', [
        { id: 's1', name: 'Базовый свет', price: 500 },
        { id: 's2', name: 'Цветной свет RGB', price: 1000 },
        { id: 's3', name: 'Дым-машина', price: 1500 }
      ]);
    }

    // 4. Создаем тестовый промокод
    if (this.get('promoCodes').length === 0) {
      this.set('promoCodes', [
        { 
          id: 'p1', 
          code: 'START10', 
          discount: 10, 
          type: 'percent', 
          validUntil: '2026-12-31', 
          limit: 100, 
          used: 0 
        }
      ]);
    }

    // 5. Инициализация пустых массивов для остальных сущностей
    if (this.get('bookings').length === 0) this.set('bookings', []);
    if (this.get('reviews').length === 0) this.set('reviews', []);
    if (this.get('notifications').length === 0) this.set('notifications', []);
  }
};

// Автоматический запуск инициализации базы при загрузке скрипта
DB.init();