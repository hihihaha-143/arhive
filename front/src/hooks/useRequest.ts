import { useEffect, useState } from 'react'
import { errorMessage } from '../api/types'

interface State<T> {
  data: T | null
  loading: boolean
  error: string | null
}

export function useRequest<T>(run: () => Promise<T>, deps: unknown[] = []): State<T> {
  const [state, setState] = useState<State<T>>({ data: null, loading: true, error: null })

  useEffect(() => {
    let cancelled = false
    setState((previous) => ({ ...previous, loading: true, error: null }))

    run()
      .then((data) => {
        if (!cancelled) setState({ data, loading: false, error: null })
      })
      .catch((error: unknown) => {
        if (!cancelled) setState({ data: null, loading: false, error: errorMessage(error) })
      })

    return () => {
      cancelled = true
    }
  }, deps)

  return state
}
