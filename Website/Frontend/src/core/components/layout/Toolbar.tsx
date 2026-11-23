import { HStack } from "@chakra-ui/react";
import { NotificationsPanel } from "./Notifications/NotificationsPanel";

export default function Toolbar() {
  return (
    <HStack
      pos="sticky"
      top={0}
      zIndex={1000}
      bg="white"
      shadow="xs"
      p={2}
      justifyContent="flex-end"
    >
      <NotificationsPanel />
    </HStack>
  );
}
