import { Field, type FieldRootProps } from "@chakra-ui/react";

interface BaseFieldProps extends FieldRootProps {
  label?: string;
  error?: string;
  helperText?: string;
  children: React.ReactNode;
}
export default function BaseField({
  label,
  error,
  helperText,
  children,
  ...props
}: BaseFieldProps) {
  return (
    <Field.Root invalid={!!error} {...props}>
      <Field.Label>{label}</Field.Label>
      {children}
      {error ? (
        <Field.ErrorText>{error}</Field.ErrorText>
      ) : helperText ? (
        <Field.HelperText>{helperText}</Field.HelperText>
      ) : null}
    </Field.Root>
  );
}
