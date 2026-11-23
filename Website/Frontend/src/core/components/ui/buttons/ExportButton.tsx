import { Box, Button, HStack, type ButtonProps } from "@chakra-ui/react";
import { LuDownload } from "react-icons/lu";

interface ExportButtonProps extends ButtonProps {
  onExport: () => void;
  label: string;
}
export default function ExportButton({
  onExport,
  label,
  ...props
}: ExportButtonProps) {
  return (
    <HStack>
      <Button
        size="sm"
        textTransform="capitalize"
        variant="outline"
        onClick={onExport}
        {...props}
      >
        <Box>
          <LuDownload />
        </Box>
        {label}
      </Button>
    </HStack>
  );
}
