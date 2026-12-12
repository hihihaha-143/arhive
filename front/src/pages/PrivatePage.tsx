import { useAuth } from '../auth/AuthContext'
import { Button } from '../components/Button'

export function PrivatePage() {
  const { user, logout } = useAuth()

  return (
    <>
      <h1>Закрытая страница</h1>
      <p className="lead">
        Сюда пускает только после входа. Пользователь: <span className="code">{user?.name}</span>
      </p>
      <p className="lead">
        <Button onClick={() => void logout()}>Выйти</Button>
      </p>
    </>
  )
}
