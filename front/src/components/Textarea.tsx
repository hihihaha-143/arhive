import { useId, type TextareaHTMLAttributes } from 'react'

interface Props extends TextareaHTMLAttributes<HTMLTextAreaElement> {
  label: string
  error?: string
}

export function Textarea({ label, error, id, ...rest }: Props) {
  const autoId = useId()
  const fieldId = id ?? autoId

  return (
    <div className="field">
      <label className="field__label" htmlFor={fieldId}>
        {label}
      </label>
      <textarea className="field__input field__input--area" id={fieldId} {...rest} />
      {error && <p className="field__error">{error}</p>}
    </div>
  )
}
