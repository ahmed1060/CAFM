import { Checkbox, type CheckboxRootProps } from "@chakra-ui/react";

interface BaseCheckboxProps extends CheckboxRootProps {
  label?: string;
}
export default function BaseCheckbox({ label, ...props }: BaseCheckboxProps) {
  return (
    <>
      <Checkbox.Root {...props}>
        <Checkbox.HiddenInput />
        <Checkbox.Control />
        {label && <Checkbox.Label>{label}</Checkbox.Label>}
      </Checkbox.Root>
    </>
  );
}
