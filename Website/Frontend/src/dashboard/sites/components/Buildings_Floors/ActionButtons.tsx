import { usePermissions } from "@/core/hooks/usePermissions";
import { HStack, IconButton } from "@chakra-ui/react";
import { FiEdit, FiTrash2 } from "react-icons/fi";

export default function ActionButtons({
  onEdit,
  onDelete,
}: {
  onEdit?: { onClick: () => void };
  onDelete?: { onClick: () => void };
}) {
  const { checkPermission } = usePermissions();
  if (!checkPermission("sites.edit")) return null;

  return (
    <HStack gap="1">
      <IconButton
        aria-label="Edit"
        size="xs"
        variant="ghost"
        color="gray.500"
        onClick={onEdit?.onClick}
      >
        <FiEdit />
      </IconButton>
      <IconButton
        aria-label="Delete"
        size="xs"
        variant="ghost"
        color="red.500"
        onClick={onDelete?.onClick}
      >
        <FiTrash2 size={16} />
      </IconButton>
    </HStack>
  );
}
