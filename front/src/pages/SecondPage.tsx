import { Link } from 'react-router-dom'

export function SecondPage() {
  return (
    <>
      <h1>Вторая страница работает</h1>
      <p className="lead">
        Это отдельный маршрут <span className="code">/second</span>. Значит роутер подключён и
        страницы можно добавлять.
      </p>
      <p className="lead">
        <Link to="/">← На главную</Link>
      </p>
    </>
  )
}
