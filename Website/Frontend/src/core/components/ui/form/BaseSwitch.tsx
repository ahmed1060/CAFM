import { Switch, type SwitchRootProps } from "@chakra-ui/react";

interface BaseSwitchProps extends SwitchRootProps {
  checked: boolean;
}
export default function BaseSwitch({ checked, ...props }: BaseSwitchProps) {
  return (
    <Switch.Root checked={checked} size="md" {...props}>
      <Switch.HiddenInput />
      <Switch.Control>
        <Switch.Thumb />
      </Switch.Control>
      <Switch.Label />
    </Switch.Root>
  );
}
