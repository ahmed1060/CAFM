import { Card, HStack, Icon, Text } from "@chakra-ui/react";
import { NavLink } from "react-router";

interface SubNavItem {
  label: string;
  to: string;
  icon?: any;
}

interface SubNavProps {
  items: SubNavItem[];
}

export default function SubNav({ items }: SubNavProps) {
  return (
    <Card.Root border="none" shadow="none">
      <Card.Body>
        <HStack bg="gray.100" w="fit" p={1} rounded="full">
          {items.map((item) => (
            <NavLink
              key={item.to}
              to={item.to}
              style={({ isActive }) => ({
                backgroundColor: isActive ? "white" : "transparent",
                padding: "8px 16px",
                borderRadius: "40px",
                fontWeight: "medium",
                fontSize: "14px",
                transition: "all 0.2s",
              })}
              end={item.to === "/ppms" || item.to === "/safety"} // Dynamic end prop might be needed but for now let's keep it simple or pass it
            >
              <HStack gap={2}>
                {item.icon && <Icon as={item.icon} size="sm" />}
                <Text>{item.label}</Text>
              </HStack>
            </NavLink>
          ))}
        </HStack>
      </Card.Body>
    </Card.Root>
  );
}
