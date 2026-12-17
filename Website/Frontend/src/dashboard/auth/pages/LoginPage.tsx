import {
  Badge,
  Box,
  Container,
  Heading,
  HStack,
  Stack,
  Text,
} from "@chakra-ui/react";
import LoginForm from "../components/LoginForm";

const LoginPage = () => {
  return (
    <Container maxW="100%" minH="100vh" display="flex" px="0" bg="gray.50">
      {/* login form part */}
      <Box w={ {base: "100%", md: "42%"}} minW="360px" bg="gray.100" px={{ base: 6, md: 10 }} py={12}>
        <Stack h="full" justify="center" maxW="md" mx="auto" gap={6}>
          <Stack gap={1}>
            <Heading size="xl" color="gray.800">
              Welcome back
            </Heading>
            <Text color="gray.600" fontSize="sm">
              Please enter your credentials to access FacilityOS.
            </Text>
          </Stack>
          <LoginForm />
        </Stack>
      </Box>
{/* background part */}
      <Box
        flex="1"
        display={{ base: "none", md: "block" }}
        position="relative"
        bgImage="image-set(url('/images/auth/login-hero-building.webp') type('image/webp'), url('/images/auth/login-hero-building.jpg') type('image/jpeg'))"
        bgSize="cover"
        bgPos="center"
        overflow="hidden"
      >
        <Box
          position="absolute"
          inset="0"
          bg="linear-gradient(to top, {colors.brand.900}, {colors.brand.900/10})"
        />

        <Stack
          position="absolute"
          bottom={{ md: 10, lg: 14 }}
          left={{ md: 10, lg: 14 }}
          right={{ md: 10, lg: 14 }}
          color="white"
          gap={4}
        >
          <Badge
            w="fit-content"
            borderRadius="full"
            px={3}
            py={1}
            bg="whiteAlpha.250"
          >
            System Operational
          </Badge>
          <Heading size="2xl" lineHeight="1.1">
            Optimize Your Operations
          </Heading>
          <Text maxW="2xl" color="gray.200">
            Smart facilities, managed better. Access your enterprise dashboard
            to monitor energy efficiency, schedule maintenance, and oversee
            asset health in real-time.
          </Text>
          <HStack pt={4} gap={{ md: 8, lg: 12 }}>
            <Box>
              <Text fontWeight="bold" fontSize="2xl">
                99.9%
              </Text>
              <Text fontSize="xs" color="whiteAlpha.800">
                Uptime
              </Text>
            </Box>
            <Box>
              <Text fontWeight="bold" fontSize="2xl">
                2.4k
              </Text>
              <Text fontSize="xs" color="whiteAlpha.800">
                Assets
              </Text>
            </Box>
            <Box>
              <Text fontWeight="bold" fontSize="2xl">
                15+
              </Text>
              <Text fontSize="xs" color="whiteAlpha.800">
                Locations
              </Text>
            </Box>
          </HStack>
        </Stack>
      </Box>
    </Container>
  );
};

export default LoginPage;
