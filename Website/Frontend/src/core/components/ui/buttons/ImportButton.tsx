import { Button, HStack, Icon, type ButtonProps } from "@chakra-ui/react";
import { LuFileUp } from "react-icons/lu";

interface ImportButtonProps extends ButtonProps {
  onImport: () => void;
  label: string;
}
export default function ImportButton({
  onImport,
  label,
  ...props
}: ImportButtonProps) {
  return (
    <HStack>
      <Button
        size="sm"
        textTransform="capitalize"
        variant="outline"
        onClick={onImport}
        {...props}
      >
        <Icon size="sm">
          <LuFileUp />
        </Icon>
        {label}
      </Button>
    </HStack>
  );
}
