import { HStack, IconButton } from "@chakra-ui/react";
import { FiEdit, FiEye, FiTrash2 } from "react-icons/fi";

export default function ActionButtons({
  onView,
  onEdit,
  onDelete,
}: {
  onView?: { onClick: () => void };
  onEdit?: { onClick: () => void };
  onDelete?: { onClick: () => void };
}) {
  return (
    <HStack gap="1">
      {onView && (
        <IconButton
          aria-label="View"
          size="xs"
          variant="ghost"
          color="gray.500"
          onClick={onView.onClick}
        >
          <FiEye />
        </IconButton>
      )}
      {onEdit && (
        <IconButton
          aria-label="Edit"
          size="xs"
          variant="ghost"
          color="gray.500"
          onClick={onEdit.onClick}
        >
          <FiEdit />
        </IconButton>
      )}
      {onDelete && (
        <IconButton
          aria-label="Delete"
          size="xs"
          variant="ghost"
          color="red.500"
          onClick={onDelete.onClick}
        >
          <FiTrash2 size={16} />
        </IconButton>
      )}
    </HStack>
  );
}
