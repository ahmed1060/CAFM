import { Suspense } from "react";
import { Box, Center, Spinner, Stack } from "@chakra-ui/react";
import { Outlet } from "react-router";
import LanguageSwitcher from "@/core/components/ui/LanguageSwitcher";

/** The frame of the password pages. They open from an email, so the language can be picked here. */
const PasswordLayout = () => (
  <Center minH="100vh" bg="gray.50" px={4} py={10}>
    <Suspense fallback={<Spinner size="xl" />}>
      <Stack w="full" maxW="md" gap={4}>
        <Box w="160px" alignSelf="flex-end">
          <LanguageSwitcher />
        </Box>
        <Box p={{ base: 5, md: 8 }} borderWidth={1} borderColor="gray.200" borderRadius="xl" bg="white" boxShadow="sm">
          <Outlet />
        </Box>
      </Stack>
    </Suspense>
  </Center>
);

export default PasswordLayout;
