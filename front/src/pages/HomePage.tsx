import { Link } from 'react-router-dom'
import { api } from '../api/client'
import { useRequest } from '../hooks/useRequest'

export function HomePage() {
  const { data, loading, error } = useRequest(() => api.ping())

  return (
    <>
      <h1>Всё на месте</h1>
      <p className="lead">
        Три части проекта проверяют друг друга: React рисует страницу, стили берут цвета из
        токенов, Laravel отвечает на запрос.
      </p>

      <div className="cards">
        <article className="card">
          <div className="card__head">
            <h2>React</h2>
            <span className="badge badge--ok">работает</span>
          </div>
          <p className="card__text">
            Страница собрана компонентом <span className="code">HomePage.tsx</span> и отрисована Vite.
          </p>
        </article>

        <article className="card">
          <div className="card__head">
            <h2>Стили</h2>
            <span className="badge badge--ok">работают</span>
          </div>
          <p className="card__text">
            Цвета и отступы — в <span className="code">styles/abstracts/_variables.scss</span>.
            Переключи тему кнопкой выше.
          </p>
        </article>

        <article className="card">
          <div className="card__head">
            <h2>Laravel</h2>
            {loading && <span className="badge badge--wait">проверяем</span>}
            {!loading && data?.ok && <span className="badge badge--ok">работает</span>}
            {!loading && !data?.ok && <span className="badge badge--err">не отвечает</span>}
          </div>
          <p className="card__text">
            Ответ <span className="code">GET /api/ping</span>:{' '}
            <span className="code">{loading ? '…' : error ?? JSON.stringify(data)}</span>
          </p>
        </article>
      </div>

      <p className="lead" style={{ marginTop: 'var(--space-5)' }}>
        <Link to="/second">Проверить роутинг →</Link>
      </p>
    </>
  )
}
