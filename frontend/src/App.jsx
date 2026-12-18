import { useEffect, useState } from 'react';
import { ApiError, api, mutate } from './api.js';

export function App() {
  const [user, setUser] = useState(undefined);
  const [loadError, setLoadError] = useState(null);

  useEffect(() => {
    let cancelled = false;
    api('/api/me')
      .then((data) => {
        if (!cancelled) {
          setLoadError(null);
          setUser(data);
        }
      })
      .catch((caught) => {
        if (cancelled) {
          return;
        }
        if (caught instanceof ApiError && caught.status === 401) {
          setLoadError(null);
          setUser(null);
          return;
        }
        setLoadError(caught);
      });
    return () => {
      cancelled = true;
    };
  }, []);

  const path = normalizePath(window.location.pathname);
  const redirectTo = nextPath(user, path);

  useEffect(() => {
    if (redirectTo) {
      window.location.replace(redirectTo);
    }
  }, [redirectTo]);

  return (
    <main>
      <h1>Аккаунт</h1>
      {(user === undefined && loadError === null) || redirectTo ? <p>Загрузка…</p> : null}
      {loadError ? <FormError error={loadError} /> : null}
      {user !== undefined && !loadError && !redirectTo ? (
        <>
          <Nav user={user} path={path} />
          <Screen user={user} path={path} onUser={setUser} />
        </>
      ) : null}
    </main>
  );
}

function Nav({ user, path }) {
  const items = user
    ? [['/profile', 'Профиль'], ['/password', 'Пароль'], ['/delete', 'Удаление']]
    : [['/login', 'Вход'], ['/register', 'Регистрация']];

  return (
    <nav>
      {items.map(([href, label]) => (
        <a key={href} href={href} aria-current={path === href ? 'page' : undefined}>{label}</a>
      ))}
      {user ? <LogoutForm onSuccess={() => window.location.assign('/login')} /> : null}
    </nav>
  );
}

function Screen({ user, path, onUser }) {
  if (path === '/login') {
    return <LoginForm onSuccess={() => window.location.assign('/profile')} />;
  }
  if (path === '/register') {
    return <RegisterForm />;
  }
  if (path === '/profile' && user) {
    return <ProfileForm user={user} onSuccess={onUser} />;
  }
  if (path === '/password' && user) {
    return <PasswordForm />;
  }
  if (path === '/delete' && user) {
    return <DeleteForm onSuccess={() => window.location.assign('/login')} />;
  }

  return (
    <section>
      <h2>Страница не найдена</h2>
      <p><a href={user ? '/profile' : '/login'}>{user ? 'В профиль' : 'Ко входу'}</a></p>
    </section>
  );
}

function normalizePath(path) {
  if (path.length > 1 && path.endsWith('/')) {
    return path.slice(0, -1);
  }

  return path;
}

function nextPath(user, path) {
  if (user === undefined) {
    return null;
  }
  if (user === null && (path === '/' || path === '/profile' || path === '/password' || path === '/delete')) {
    return '/login';
  }
  if (user && (path === '/' || path === '/login' || path === '/register')) {
    return '/profile';
  }

  return null;
}

function RegisterForm() {
  const form = useSubmit();
  const [email, setEmail] = useState('');
  const [name, setName] = useState('');
  const [password, setPassword] = useState('');
  const [done, setDone] = useState(false);

  return (
    <section>
      <h2>Регистрация</h2>
      <form
        onSubmit={(event) => {
          setDone(false);
          form.submit(event, async () => {
            await mutate('/api/register', 'POST', { email, name, password });
            setPassword('');
            setDone(true);
          });
        }}
      >
        <Field label="Почта" value={email} onChange={setEmail} autoComplete="username" />
        <Field label="Имя" value={name} onChange={setName} autoComplete="name" />
        <Field label="Пароль" type="password" value={password} onChange={setPassword} autoComplete="new-password" />
        <p className="hint">Минимум 8 символов, заглавная и строчная буква, цифра и символ.</p>
        <button type="submit" disabled={form.pending}>Создать</button>
        <FormError error={form.error} />
        {done ? <p className="note">Аккаунт создан. Войдите отдельно.</p> : null}
      </form>
    </section>
  );
}

function LoginForm({ onSuccess }) {
  const form = useSubmit();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');

  return (
    <section>
      <h2>Вход</h2>
      <form
        onSubmit={(event) => form.submit(event, async () => {
          const data = await mutate('/api/login', 'POST', { email, password });
          setPassword('');
          onSuccess(data);
        })}
      >
        <Field label="Почта" value={email} onChange={setEmail} autoComplete="username" />
        <Field label="Пароль" type="password" value={password} onChange={setPassword} autoComplete="current-password" />
        <button type="submit" disabled={form.pending}>Войти</button>
        <FormError error={form.error} />
      </form>
    </section>
  );
}

function ProfileForm({ user, onSuccess }) {
  const form = useSubmit();
  const [name, setName] = useState(user.name);
  const [email, setEmail] = useState(user.email);
  const [currentPassword, setCurrentPassword] = useState('');

  useEffect(() => {
    setName(user.name);
    setEmail(user.email);
  }, [user]);

  return (
    <section>
      <h2>Профиль</h2>
      <form
        onSubmit={(event) => form.submit(event, async () => {
          const body = { name, email };
          if (email.trim().toLowerCase() !== user.email) {
            body.current_password = currentPassword;
          }
          const data = await mutate('/api/me', 'PATCH', body);
          setCurrentPassword('');
          onSuccess(data);
        })}
      >
        <Field label="Имя" value={name} onChange={setName} autoComplete="name" />
        <Field label="Почта" value={email} onChange={setEmail} autoComplete="username" />
        {email.trim().toLowerCase() !== user.email ? (
          <Field
            label="Текущий пароль"
            type="password"
            value={currentPassword}
            onChange={setCurrentPassword}
            autoComplete="current-password"
          />
        ) : null}
        <button type="submit" disabled={form.pending}>Сохранить</button>
        <FormError error={form.error} />
      </form>
    </section>
  );
}

function PasswordForm() {
  const form = useSubmit();
  const [currentPassword, setCurrentPassword] = useState('');
  const [newPassword, setNewPassword] = useState('');
  const [done, setDone] = useState(false);

  return (
    <section>
      <h2>Смена пароля</h2>
      <form
        onSubmit={(event) => {
          setDone(false);
          form.submit(event, async () => {
            await mutate('/api/me/password', 'PATCH', {
              current_password: currentPassword,
              new_password: newPassword,
            });
            setCurrentPassword('');
            setNewPassword('');
            setDone(true);
          });
        }}
      >
        <Field label="Текущий пароль" type="password" value={currentPassword} onChange={setCurrentPassword} autoComplete="current-password" />
        <Field label="Новый пароль" type="password" value={newPassword} onChange={setNewPassword} autoComplete="new-password" />
        <p className="hint">Минимум 8 символов, заглавная и строчная буква, цифра и символ.</p>
        <button type="submit" disabled={form.pending}>Сменить</button>
        <FormError error={form.error} />
        {done ? <p className="note">Пароль изменён.</p> : null}
      </form>
    </section>
  );
}

function LogoutForm({ onSuccess }) {
  const form = useSubmit();

  return (
    <form onSubmit={(event) => form.submit(event, async () => {
      await mutate('/api/logout', 'POST');
      onSuccess();
    })}
    >
      <button type="submit" disabled={form.pending}>Выйти</button>
      <FormError error={form.error} />
    </form>
  );
}

function DeleteForm({ onSuccess }) {
  const form = useSubmit();
  const [password, setPassword] = useState('');

  return (
    <section>
      <h2>Удаление</h2>
      <form
        onSubmit={(event) => form.submit(event, async () => {
          await mutate('/api/me', 'DELETE', { password });
          onSuccess();
        })}
      >
        <Field label="Пароль" type="password" value={password} onChange={setPassword} autoComplete="current-password" />
        <button className="danger" type="submit" disabled={form.pending}>Удалить аккаунт</button>
        <FormError error={form.error} />
      </form>
    </section>
  );
}

function Field({ label, value, onChange, type = 'text', autoComplete }) {
  return (
    <label>
      {label}
      <input
        type={type}
        value={value}
        autoComplete={autoComplete}
        onChange={(event) => onChange(event.target.value)}
      />
    </label>
  );
}

function FormError({ error }) {
  if (!error) {
    return null;
  }
  const fields = error.fields && typeof error.fields === 'object' ? Object.entries(error.fields) : [];
  if (fields.length > 0) {
    return (
      <ul className="error">
        {fields.flatMap(([name, message]) => String(message).split('\n').map((line, index) => (
          <li key={`${name}-${index}`}>{line}</li>
        )))}
      </ul>
    );
  }

  const message = error instanceof ApiError ? error.message : 'Нет связи с сервером';
  return <p className="error">{message}</p>;
}

function useSubmit() {
  const [error, setError] = useState(null);
  const [pending, setPending] = useState(false);

  async function submit(event, run) {
    event.preventDefault();
    if (pending) {
      return;
    }
    setPending(true);
    setError(null);
    try {
      await run();
    } catch (caught) {
      setError(caught);
    } finally {
      setPending(false);
    }
  }

  return { error, pending, submit };
}
